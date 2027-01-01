<?php

declare(strict_types=1);

namespace App\Modules\Booking\Bookings;

use Carbon\CarbonImmutable;

/**
 * The last moment for a cancel that returns the credit. This moment itself is in time.
 */
final readonly class CancelLimit
{
    private function __construct(public CarbonImmutable $time) {}

    public static function of(CarbonImmutable $startsAt, int $hours): self
    {
        return new self($startsAt->subHours($hours));
    }

    public function isInTime(): bool
    {
        return ! $this->time->isPast();
    }
}
