<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use Carbon\CarbonImmutable;

/**
 * It contains its start, but not its end.
 */
final readonly class TimeSpan
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}

    public static function minutes(CarbonImmutable $startsAt, int $minutes): self
    {
        return new self($startsAt, $startsAt->addMinutes($minutes));
    }

    public function overlaps(self $other): bool
    {
        return $this->startsAt->lessThan($other->endsAt) && $other->startsAt->lessThan($this->endsAt);
    }
}
