<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

enum BookingState: string
{
    case Booked = 'booked';
    case CancelledInTime = 'cancelled_in_time';
    case CancelledLate = 'cancelled_late';
    case CancelledByStudio = 'cancelled_by_studio';
    case Attended = 'attended';
    case NoShow = 'no_show';

    /**
     * The states that take the spot. The unique indexes of the table name the same states.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Booked, self::Attended, self::NoShow];
    }

    /**
     * @return string the key of the message after a cancel
     */
    public function cancelText(): string
    {
        return $this === self::CancelledLate ? 'booking.cancelled.credit_lost' : 'booking.cancelled.credit_returned';
    }
}
