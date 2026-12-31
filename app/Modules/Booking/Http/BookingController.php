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
use App\Modules\Booking\Queries\ListMemberBookings;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\SessionKind;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The bookings that a member makes and cancels.
 */
final class BookingController extends Controller
{
    private const int PAGE_SIZE = 20;

    public function __construct(
        private readonly FindBooking $findBooking,
        private readonly FindBookingTerms $findTerms,
        private readonly FindRoom $findRoom,
        private readonly FindSession $findSession,
        private readonly ListTakenSpots $listTakenSpots,
    ) {}

    public function index(Request $request, #[CurrentUser] User $member, ListMemberBookings $listMemberBookings): Response
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max_digits:9']]);

        $isOld = $request->query('show') === 'old';
        $bookings = array_values(array_filter(
            $listMemberBookings->get($member->id),
            fn (BookingData $booking): bool => $booking->isNext !== $isOld,
        ));
        $ordered = $isOld ? array_reverse($bookings) : $bookings;
        // After the cancel of its only booking, the last page does not exist.
        $lastPage = max(1, (int) ceil(count($ordered) / self::PAGE_SIZE));
        $page = min($request->integer('page', 1), $lastPage);

        return Inertia::render('booking/MyBookings', [
            'isOld' => $isOld,
            'bookings' => array_slice($ordered, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'nextPage' => $page < $lastPage ? $page + 1 : null,
        ]);
    }

    public function create(int $session, #[CurrentUser] User $member, FindActiveBooking $findActiveBooking): Response
    {
        $sessionData = $this->findSession->get($session);

        return Inertia::render('booking/ChooseSpot', [
            'session' => $sessionData,
            'hasStarted' => $sessionData->startsAt->isPast(),
            'room' => $this->findRoom->get($sessionData->roomId),
            'takenSpotIds' => array_keys($this->listTakenSpots->get($session)),
            'ownBooking' => $findActiveBooking->get($session, $member->id),
            'terms' => $this->findTerms->get($sessionData, $member->id),
        ]);
    }

    /**
     * The member checks the spot, the credit and the time limit before the booking.
     */
    public function review(int $session, int $spot, #[CurrentUser] User $member): Response|RedirectResponse
    {
        $sessionData = $this->findSession->get($session);
        $room = $this->findRoom->get($sessionData->roomId);
        $spotData = array_find($room->spots, fn (SpotData $data): bool => $data->id === $spot);
        $takenSpots = $this->listTakenSpots->get($session);
        $terms = $this->findTerms->get($sessionData, $member->id);

        // The room map says why the booking is not possible.
        if ($spotData === null || array_key_exists($spot, $takenSpots) || in_array($member->id, $takenSpots, true)
            || $sessionData->kind !== SessionKind::Group || $sessionData->isCancelled || $sessionData->startsAt->isPast()
            || $terms->opensOn !== null || $terms->credits === null) {
            return to_route('bookings.create', $session);
        }

        return Inertia::render('booking/ReviewBooking', [
            'session' => $sessionData,
            'room' => $room,
            'spot' => $spotData,
            'terms' => $terms,
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(int $session, BookSpotRequest $request, #[CurrentUser] User $member, BookSpot $bookSpot): RedirectResponse
    {
        $bookingId = $bookSpot->handle(
            $member->id,
            $member->id,
            $session,
            $request->integer('spot_id'),
            $request->integer('version'),
            BookSpotRequest::seenLimit($request),
        );

        return to_route('bookings.show', $bookingId);
    }

    public function show(int $booking, #[CurrentUser] User $member): Response|RedirectResponse
    {
        $data = $this->ownBooking($booking, $member);

        return $data->isNext
            ? Inertia::render('booking/Booked', ['booking' => $data])
            : to_route('bookings.index', ['show' => 'old']);
    }

    /**
     * @throws Refusal
     */
    public function cancel(int $booking, CancelBookingRequest $request, #[CurrentUser] User $member, CancelBooking $cancelBooking): RedirectResponse
    {
        $this->ownBooking($booking, $member);
        $message = $cancelBooking->handle($member->id, $booking, CancelReason::Member, $request->boolean('expects_credit'))->cancelText();
        Inertia::flash('toast', ['type' => 'success', 'message' => Lang::string($message)]);

        return back();
    }

    /**
     * A booking of a different member does not exist for this member.
     */
    private function ownBooking(int $bookingId, User $member): BookingData
    {
        $booking = $this->findBooking->get($bookingId);
        abort_unless($booking->memberId === $member->id, 404);

        return $booking;
    }
}
