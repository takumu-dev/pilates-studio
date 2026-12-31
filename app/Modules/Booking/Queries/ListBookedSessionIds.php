<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;

final readonly class ListBookedSessionIds
{
    /**
     * @param  list<int>  $sessionIds
     * @return list<int> the sessions in which this member has a spot
     */
    public function get(int $memberId, array $sessionIds): array
    {
        return array_values(Booking::query()
            ->where('member_id', $memberId)
            ->whereIn('session_id', $sessionIds)
            ->whereIn('state', BookingState::active())
            ->get()
            ->map(fn (Booking $booking): int => $booking->session_id)
            ->all());
    }
}
