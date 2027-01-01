<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Queries\ListMemberBookings;
use App\Modules\Credits\Queries\ListMemberCredits;
use App\Modules\People\Actions\AddMember;
use App\Modules\People\Actions\RemindMember;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindMember;
use App\Modules\People\Queries\FindMemberAccount;
use App\Modules\People\Queries\FindMemberByEmail;
use App\Modules\People\Queries\ListMembers;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Data\InvoiceData;
use App\Modules\Sales\Queries\ListMemberInvoices;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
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
        private readonly ListMemberCredits $listMemberCredits,
    ) {}

    public function index(Request $request, ListMembers $listMembers): Response
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        $search = $request->string('search')->trim()->value();
        $members = $listMembers->get($search);
        $page = array_slice($members, 0, ListMembers::LIMIT);

        return Inertia::render('people/Members', [
            'search' => $search,
            'members' => $page,
            'hasMore' => count($members) > count($page),
            'credits' => $this->listMemberCredits->get(array_column($page, 'id')),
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
            $request->homeLocationId(),
            $request->language(),
        );
        $this->tell($isInvited ? Lang::string('people.members.invited') : Lang::string('people.members.added'));

        return to_route($request->boolean('sell') ? 'sales.create' : 'members.show', $findMemberByEmail->get($email)?->id);
    }

    public function show(
        int $member,
        #[CurrentUser] User $user,
        FindAccess $findAccess,
        FindMemberAccount $findMemberAccount,
        ListMemberInvoices $listMemberInvoices,
        ListMemberBookings $listMemberBookings,
    ): Response {
        $access = $findAccess->get($user->id);

        return Inertia::render('people/Member', [
            'member' => $this->find($member),
            'account' => $findMemberAccount->get($member),
            'credits' => $this->listMemberCredits->get([$member])[$member],
            'bookings' => array_values(array_filter(
                $listMemberBookings->get($member),
                fn (BookingData $booking): bool => $booking->isNext,
            )),
            'invoices' => array_values(array_filter(
                $listMemberInvoices->get($member),
                fn (InvoiceData $invoice): bool => $access->may(Permission::Sell, $invoice->locationId),
            )),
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
