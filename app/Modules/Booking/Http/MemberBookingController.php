<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Data\CancelReason;
use App\Modules\Booking\Queries\FindActiveBooking;
use App\Modules\Booking\Queries\FindBooking;
use App\Modules\Booking\Queries\FindBookingTerms;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindMember;
use App\Modules\People\Queries\ListMembers;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The bookings that the staff makes and cancels for a member, at the own locations.
 */
final class MemberBookingController extends Controller
{
    private const int MAX_FOUND = 8;

    public function __construct(
        private readonly FindAccess $findAccess,
        private readonly FindBooking $findBooking,
        private readonly FindMember $findMember,
    ) {}

    public function create(
        int $session,
        Request $request,
        #[CurrentUser] User $user,
        FindSession $findSession,
        FindRoom $findRoom,
        FindBookingTerms $findTerms,
        ListTakenSpots $listTakenSpots,
        FindActiveBooking $findActiveBooking,
        ListMembers $listMembers,
    ): Response {
        $request->validate([
            'member' => ['nullable', 'integer', 'max_digits:18'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $sessionData = $findSession->get($session);
        $room = $findRoom->get($sessionData->roomId);
        $this->checkLocation($user, $room->location->id);
        $member = $request->filled('member') ? $this->member($request->integer('member')) : null;
        $search = $request->string('search')->trim()->value();

        return Inertia::render('booking/BookForMember', [
            'session' => $sessionData,
            'hasStarted' => $sessionData->startsAt->isPast(),
            'room' => $room,
            'takenSpotIds' => array_keys($listTakenSpots->get($session)),
            'member' => $member,
            'memberBooking' => $member === null ? null : $findActiveBooking->get($session, $member->id),
            'terms' => $findTerms->get($sessionData, $member?->id),
            'search' => $search,
            'found' => $search === '' ? [] : array_slice($listMembers->get($search), 0, self::MAX_FOUND),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(int $session, MemberBookingRequest $request, #[CurrentUser] User $user, BookSpot $bookSpot): RedirectResponse
    {
        $bookingId = $bookSpot->handle(
            $user->id,
            $this->member($request->integer('member_id'))->id,
            $session,
            $request->integer('spot_id'),
            $request->integer('version'),
            BookSpotRequest::seenLimit($request),
        );

        return to_route('member-bookings.show', $bookingId);
    }

    public function show(int $booking, #[CurrentUser] User $user): Response|RedirectResponse
    {
        $data = $this->bookingAtOwnLocation($booking, $user);

        // After a cancel, the member does not have this spot.
        if (! $data->isNext) {
            return to_route('members.show', $data->memberId);
        }

        return Inertia::render('booking/BookedForMember', [
            'booking' => $data,
            'member' => $this->member($data->memberId),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function cancel(int $booking, CancelBookingRequest $request, #[CurrentUser] User $user, CancelBooking $cancelBooking): RedirectResponse
    {
        $this->bookingAtOwnLocation($booking, $user);
        $message = $cancelBooking->handle($user->id, $booking, CancelReason::Member, $request->boolean('expects_credit'))->cancelText();
        Inertia::flash('toast', ['type' => 'success', 'message' => Lang::string($message)]);

        return back();
    }

    private function member(int $personId): MemberData
    {
        return $this->findMember->get($personId) ?? abort(404);
    }

    private function bookingAtOwnLocation(int $bookingId, User $user): BookingData
    {
        $booking = $this->findBooking->get($bookingId);
        $this->checkLocation($user, $booking->location->id);

        return $booking;
    }

    /**
     * A session at a different location does not exist for a manager or the front desk.
     */
    private function checkLocation(User $user, int $locationId): void
    {
        abort_unless($this->findAccess->get($user->id)->may(Permission::BookForMembers, $locationId), 404);
    }
}
