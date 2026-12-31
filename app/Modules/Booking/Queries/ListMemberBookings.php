<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Bookings\DescribeBookings;
use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Models\Booking;

final readonly class ListMemberBookings
{
    public function __construct(private DescribeBookings $describeBookings) {}

    /**
     * @return list<BookingData> all bookings of the member, with the first session at the top
     */
    public function get(int $memberId): array
    {
        $bookings = $this->describeBookings->handle(
            Booking::query()->where('member_id', $memberId)->orderBy('id')->get(),
        );
        usort($bookings, fn (BookingData $one, BookingData $other): int => $one->session->startsAt <=> $other->session->startsAt);

        return $bookings;
    }
}
