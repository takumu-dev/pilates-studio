<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;

final readonly class CountBookings
{
    /**
     * @param  list<int>  $sessionIds
     * @return array<int, int> the number of taken spots for the number of each session that has a booking
     */
    public function get(array $sessionIds): array
    {
        $counts = [];

        foreach (Booking::query()
            ->whereIn('session_id', $sessionIds)
            ->whereIn('state', BookingState::active())
            ->get('session_id') as $booking) {
            $counts[$booking->session_id] = ($counts[$booking->session_id] ?? 0) + 1;
        }

        return $counts;
    }
}
