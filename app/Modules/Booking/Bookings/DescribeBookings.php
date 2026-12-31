<?php

declare(strict_types=1);

namespace App\Modules\Booking\Bookings;

use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use App\Modules\Credits\Queries\ListUsedCredits;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListSpots;
use App\Modules\Schedule\Queries\ListSessionsById;
use Closure;
use Illuminate\Support\Collection;

/**
 * Adds the session, the spot and the credit to each booking.
 */
final readonly class DescribeBookings
{
    public function __construct(
        private ListSessionsById $listSessions,
        private ListSpots $listSpots,
        private ListUsedCredits $listUsedCredits,
        private FindRoom $findRoom,
    ) {}

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return list<BookingData> in the same order
     */
    public function handle(Collection $bookings): array
    {
        $sessions = $this->listSessions->get($this->ids($bookings, fn (Booking $booking): int => $booking->session_id));
        $spots = $this->listSpots->get($this->ids($bookings, fn (Booking $booking): int => $booking->spot_id));
        $credits = $this->listUsedCredits->get($this->ids($bookings, fn (Booking $booking): int => $booking->credit_entry_id));
        $rooms = [];

        foreach ($sessions as $session) {
            $rooms[$session->roomId] ??= $this->findRoom->get($session->roomId);
        }

        return array_values($bookings->map(function (Booking $booking) use ($sessions, $spots, $credits, $rooms): BookingData {
            $session = $sessions[$booking->session_id];
            $room = $rooms[$session->roomId];
            $limit = CancelLimit::of($session->startsAt, $booking->cancel_hours);

            return new BookingData(
                $booking->id,
                $booking->member_id,
                $session,
                $room->name,
                $room->location,
                $spots[$booking->spot_id],
                $booking->state,
                $credits[$booking->credit_entry_id],
                $limit->time,
                $limit->isInTime(),
                $booking->state === BookingState::Booked && ! $session->endsAt->isPast(),
                $booking->state === BookingState::Booked && ! $session->startsAt->isPast(),
            );
        })->all());
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @param  Closure(Booking): int  $id
     * @return list<int>
     */
    private function ids(Collection $bookings, Closure $id): array
    {
        return array_values($bookings->map($id)->all());
    }
}
