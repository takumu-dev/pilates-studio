<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Http\Controllers\Controller;
use App\Modules\People\Actions\AddMember;
use App\Modules\People\Actions\RemindMember;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Queries\FindMember;
use App\Modules\People\Queries\FindMemberAccount;
use App\Modules\People\Queries\FindMemberByEmail;
use App\Modules\People\Queries\ListMembers;
use App\Modules\Places\Queries\ListLocations;
use App\Support\Refusal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class MemberController extends Controller
{
    public function __construct(
        private readonly FindMember $findMember,
        private readonly ListLocations $listLocations,
    ) {}

    public function index(Request $request, ListMembers $listMembers): Response
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        $search = $request->string('search')->trim()->value();
        $members = $listMembers->get($search);

        return Inertia::render('people/Members', [
            'search' => $search,
            'members' => array_slice($members, 0, ListMembers::LIMIT),
            'hasMore' => count($members) > ListMembers::LIMIT,
            'locations' => $this->listLocations->get(),
        ]);
    }

    public function create(Request $request): Response
    {
        $request->validate(['name' => ['nullable', 'string', 'max:255']]);

        return Inertia::render('people/AddMember', [
            'newName' => $request->string('name')->value(),
            'locations' => $this->listLocations->get(),
            // After the form found an address that a member has.
            'memberWithEmail' => $request->session()->get('member_with_email'),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(AddMemberRequest $request, AddMember $addMember, FindMemberByEmail $findMemberByEmail): RedirectResponse
    {
        $email = $request->string('email')->value();
        $member = $findMemberByEmail->get($email);

        if ($member !== null) {
            return back()
                ->withErrors(['email' => __('people.refusals.email_taken')])
                ->with('member_with_email', ['id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        }

        $isInvited = $addMember->handle(
            $request->string('name')->value(),
            $email,
            $request->string('phone')->value(),
            $request->integer('home_location_id'),
            $request->language(),
        );
        $this->tell($isInvited ? Lang::string('people.members.invited') : Lang::string('people.members.added'));

        return to_route('members.show', $findMemberByEmail->get($email)?->id);
    }

    public function show(int $member, FindMemberAccount $findMemberAccount): Response
    {
        return Inertia::render('people/Member', [
            'member' => $this->find($member),
            'account' => $findMemberAccount->get($member),
            'locations' => $this->listLocations->get(),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function invite(int $member, RemindMember $remindMember): RedirectResponse
    {
        $remindMember->handle($this->find($member)->id);
        $this->tell(Lang::string('people.members.email_sent'));

        return to_route('members.show', $member);
    }

    private function find(int $personId): MemberData
    {
        return $this->findMember->get($personId) ?? abort(404);
    }

    private function tell(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
