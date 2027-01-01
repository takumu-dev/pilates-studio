<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * A day at a location, for example 2027-03-01. It has no time and no time zone. The module Places
 * knows which day it is at a location.
 */
final readonly class LocalDay implements JsonSerializable, Stringable
{
    private function __construct(private CarbonImmutable $day) {}

    /**
     * @param  string  $day  for example "2027-03-01", as in a column with the type date
     */
    public static function fromString(string $day): self
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $day, 'UTC');

        // PHP changes 30 February into 2 March.
        if ($date?->format('Y-m-d') !== $day) {
            throw new InvalidArgumentException("\"{$day}\" is not a day.");
        }

        return new self($date);
    }

    public function addDays(int $days): self
    {
        return new self($this->day->addDays($days));
    }

    /**
     * @return int the number of the day in its month, from 1 to 31
     */
    public function dayOfMonth(): int
    {
        return $this->day->day;
    }

    /**
     * @param  int  $dayOfMonth  from 1 to 31
     * @return self this day of the next month, or the last day when the next month is too short
     */
    public function inNextMonth(int $dayOfMonth): self
    {
        $month = $this->day->firstOfMonth()->addMonth();

        return new self($month->addDays(min($dayOfMonth, $month->daysInMonth) - 1));
    }

    /**
     * @return self the Monday of the week of this day
     */
    public function monday(): self
    {
        return $this->addDays(1 - $this->day->dayOfWeekIso);
    }

    public function isBefore(self $other): bool
    {
        return $this->day->lessThan($other->day);
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->day->format('Y-m-d');
    }

    #[\Override]
    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
