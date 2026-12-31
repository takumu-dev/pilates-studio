<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Actions\AddPersonToTeam;
use App\Modules\People\Actions\ChangeRoles;
use App\Modules\People\Actions\SendInvitation;
use App\Modules\People\Data\Permission;
use App\Modules\People\Data\TeamPerson;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\ListTeam;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Queries\ListLocations;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class TeamController extends Controller
{
    public function __construct(
        private readonly ListTeam $listTeam,
        private readonly ListLocations $listLocations,
        private readonly FindAccess $findAccess,
    ) {}

    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('people/Team', [
            'team' => $this->listTeam->get($user->id),
            'locations' => $this->listLocations->get(),
        ]);
    }

    public function create(#[CurrentUser] User $user): Response
    {
        return Inertia::render('people/AddPerson', $this->choices($user));
    }

    /**
     * @throws Refusal
     */
    public function store(AddPersonRequest $request, #[CurrentUser] User $user, AddPersonToTeam $addPersonToTeam): RedirectResponse
    {
        $isInvited = $addPersonToTeam->handle(
            $user->id,
            $request->string('name')->value(),
            $request->string('email')->value(),
            $request->string('phone')->value(),
            $request->roles(),
            $request->locationIds(),
        );

        return $this->toTeam($isInvited ? Lang::string('people.invitation_sent') : Lang::string('people.added_to_team'));
    }

    public function edit(int $person, #[CurrentUser] User $user): Response
    {
        return Inertia::render('people/ChangePerson', [
            'person' => $this->find($user, $person),
            ...$this->choices($user),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(int $person, ChangePersonRequest $request, #[CurrentUser] User $user, ChangeRoles $changeRoles): RedirectResponse
    {
        $changeRoles->handle($user->id, $this->find($user, $person)->id, $request->roles(), $request->locationIds());

        return $this->toTeam(Lang::string('people.changed'));
    }

    /**
     * @throws Refusal
     */
    public function destroy(int $person, #[CurrentUser] User $user, ChangeRoles $changeRoles): RedirectResponse
    {
        $changeRoles->handle($user->id, $this->find($user, $person)->id, [], []);

        return $this->toTeam(Lang::string('people.removed'));
    }

    /**
     * @throws Refusal
     */
    public function invite(int $person, #[CurrentUser] User $user, SendInvitation $sendInvitation): RedirectResponse
    {
        $sendInvitation->handle($this->find($user, $person)->id);

        return $this->toTeam(Lang::string('people.invitation_sent'));
    }

    /**
     * A person that the user cannot see does not exist for this user.
     */
    private function find(User $user, int $personId): TeamPerson
    {
        $person = array_find($this->listTeam->get($user->id), fn (TeamPerson $person): bool => $person->id === $personId);

        abort_if($person === null, 404);
        abort_unless($person->canChange, 403);

        return $person;
    }

    /**
     * @return array{canChooseManagers: bool, locations: list<LocationData>} what this user can select in the form
     */
    private function choices(User $user): array
    {
        $access = $this->findAccess->get($user->id);

        return [
            'canChooseManagers' => $access->may(Permission::ManageManagers),
            'locations' => array_values(array_filter(
                $this->listLocations->get(),
                fn (LocationData $location): bool => $access->worksAt($location->id),
            )),
        ];
    }

    private function toTeam(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('team.index');
    }
}
