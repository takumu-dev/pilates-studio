<?php

declare(strict_types=1);

namespace App\Modules\Places\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Actions\ChangeRoom;
use App\Modules\Places\Actions\MakeRoom;
use App\Modules\Places\Data\RoomData;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Places\Queries\FindRoom;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class RoomController extends Controller
{
    public function __construct(private readonly FindAccess $findAccess) {}

    public function create(int $location, #[CurrentUser] User $user, FindLocation $findLocation): Response
    {
        $this->checkLocation($user, $location);

        return $this->roomMap(['id' => $location, 'name' => $findLocation->get($location)->name], null);
    }

    /**
     * @throws Refusal
     */
    public function store(int $location, RoomRequest $request, #[CurrentUser] User $user, MakeRoom $makeRoom): RedirectResponse
    {
        $makeRoom->handle($user->id, $location, $request->details());

        return $this->toLocations(Lang::string('places.room_made'));
    }

    public function edit(int $room, #[CurrentUser] User $user, FindRoom $findRoom): Response
    {
        $data = $findRoom->get($room);
        $this->checkLocation($user, $data->location->id);

        return $this->roomMap(['id' => $data->location->id, 'name' => $data->location->name], $data);
    }

    /**
     * @throws Refusal
     */
    public function update(int $room, RoomRequest $request, #[CurrentUser] User $user, ChangeRoom $changeRoom): RedirectResponse
    {
        $changeRoom->handle($user->id, $room, $request->integer('version'), $request->details());

        return $this->toLocations(Lang::string('places.room_changed'));
    }

    /**
     * @param  array{id: int, name: string}  $location
     */
    private function roomMap(array $location, ?RoomData $room): Response
    {
        return Inertia::render('places/RoomMap', [
            'location' => $location,
            'room' => $room,
            'maxRows' => RoomRequest::MAX_ROWS,
            'maxColumns' => RoomRequest::MAX_COLUMNS,
        ]);
    }

    /**
     * A room at a different location does not exist for a manager.
     */
    private function checkLocation(User $user, int $locationId): void
    {
        abort_unless($this->findAccess->get($user->id)->worksAt($locationId), 404);
    }

    private function toLocations(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('locations.index');
    }
}
