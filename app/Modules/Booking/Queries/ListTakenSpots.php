<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;

final readonly class ListTakenSpots
{
    /**
     * @return array<int, int> the number of the member for the number of each taken spot
     */
    public function get(int $sessionId): array
    {
        return Booking::query()
            ->where('session_id', $sessionId)
            ->whereIn('state', BookingState::active())
            ->orderBy('spot_id')
            ->get()
            ->mapWithKeys(fn (Booking $booking): array => [$booking->spot_id => $booking->member_id])
            ->all();
    }
}
