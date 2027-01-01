<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\Attendance;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use App\Modules\People\Queries\ListNames;
use App\Modules\Places\Queries\ListSpots;

final readonly class ListAttendance
{
    public function __construct(
        private ListNames $listNames,
        private ListSpots $listSpots,
    ) {}

    /**
     * @return list<Attendance> the bookings of the session that are not cancelled, in the order of the rows and columns
     */
    public function get(int $sessionId): array
    {
        $bookings = Booking::query()
            ->where('session_id', $sessionId)
            ->whereIn('state', BookingState::active())
            ->get();
        $names = $this->listNames->get(array_values($bookings->map(fn (Booking $booking): int => $booking->member_id)->all()));
        $spots = $this->listSpots->get(array_values($bookings->map(fn (Booking $booking): int => $booking->spot_id)->all()));
        $attendance = array_values($bookings->map(fn (Booking $booking): Attendance => new Attendance(
            $booking->id,
            $names[$booking->member_id],
            $spots[$booking->spot_id],
            $booking->state,
        ))->all());
        // A removed spot can have the same place as a new one.
        usort($attendance, fn (Attendance $a, Attendance $b): int => [$a->spot->row, $a->spot->column, $a->id] <=> [$b->spot->row, $b->spot->column, $b->id]);

        return $attendance;
    }
}
