<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use App\Modules\Schedule\Queries\ListFutureSessionIds;

final readonly class ListSpotsWithFutureBookings
{
    public function __construct(private ListFutureSessionIds $listFutureSessionIds) {}

    /**
     * @return list<int> the spots of the room that a member booked for a session that did not end yet
     */
    public function get(int $roomId): array
    {
        return array_values(Booking::query()
            ->whereIn('session_id', $this->listFutureSessionIds->get([$roomId]))
            ->whereIn('state', BookingState::active())
            ->get()
            ->map(fn (Booking $booking): int => $booking->spot_id)
            ->unique()
            ->all());
    }
}
