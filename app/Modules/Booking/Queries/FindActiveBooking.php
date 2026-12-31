<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Bookings\DescribeBookings;
use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;

final readonly class FindActiveBooking
{
    public function __construct(private DescribeBookings $describeBookings) {}

    /**
     * @return BookingData|null null when the member has no spot in the session
     */
    public function get(int $sessionId, int $memberId): ?BookingData
    {
        return $this->describeBookings->handle(Booking::query()
            ->where('session_id', $sessionId)
            ->where('member_id', $memberId)
            ->whereIn('state', BookingState::active())
            ->get())[0] ?? null;
    }
}
