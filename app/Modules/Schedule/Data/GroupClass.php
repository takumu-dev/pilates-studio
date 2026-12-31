<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use App\Support\LocalDay;

/**
 * A new group class, as a form gives it.
 */
final readonly class GroupClass
{
    /**
     * @param  string  $clock  the start on the clock at the location, for example "18:30"
     * @param  LocalDay|null  $repeatUntil  the class repeats each week, and this day is the last possible day
     */
    public function __construct(
        public int $classTypeId,
        public int $instructorId,
        public int $roomId,
        public LocalDay $day,
        public string $clock,
        public int $minutes,
        public ?LocalDay $repeatUntil = null,
    ) {}

    /**
     * @return non-empty-list<LocalDay> one day for each session
     */
    public function days(): array
    {
        $days = [$this->day];

        if ($this->repeatUntil !== null) {
            for ($day = $this->day->addDays(7); ! $this->repeatUntil->isBefore($day); $day = $day->addDays(7)) {
                $days[] = $day;
            }
        }

        return $days;
    }
}
