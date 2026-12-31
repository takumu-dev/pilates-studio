<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

/**
 * What the page said about a cancel before the booking.
 */
final readonly class SeenLimit
{
    /**
     * @param  int  $cancelHours  the time limit
     * @param  bool  $isInTime  true when a cancel could still return the credit
     */
    public function __construct(
        public int $cancelHours,
        public bool $isInTime,
    ) {}
}
