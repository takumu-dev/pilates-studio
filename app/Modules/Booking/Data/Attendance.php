<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Modules\Places\Data\SpotData;

/**
 * One line of the attendance list. With the state "booked", nobody recorded yet who came.
 */
final readonly class Attendance
{
    /**
     * @param  int  $id  the number of the booking
     */
    public function __construct(
        public int $id,
        public string $memberName,
        public SpotData $spot,
        public BookingState $state,
    ) {}
}
