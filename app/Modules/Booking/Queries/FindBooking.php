<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Bookings\DescribeBookings;
use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Models\Booking;

final readonly class FindBooking
{
    public function __construct(private DescribeBookings $describeBookings) {}

    public function get(int $bookingId): BookingData
    {
        return $this->describeBookings->handle(collect([Booking::query()->findOrFail($bookingId)]))[0];
    }
}
