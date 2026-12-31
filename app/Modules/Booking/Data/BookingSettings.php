<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

/**
 * They are valid for all locations.
 */
final readonly class BookingSettings
{
    /**
     * @param  int  $cancelHours  a cancel returns the credit until this number of hours before the start
     * @param  int  $daysAhead  a member can book until this number of days after today
     * @param  int  $version  a change of the settings needs it
     */
    public function __construct(
        public int $cancelHours,
        public int $daysAhead,
        public int $version,
    ) {}

    /**
     * @return array{cancelHours: int, daysAhead: int} the values for the history, without the version
     */
    public function values(): array
    {
        return ['cancelHours' => $this->cancelHours, 'daysAhead' => $this->daysAhead];
    }
}
