<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

/**
 * The new instructor and the new time of a session. The day and the room stay.
 */
final readonly class SessionChange
{
    /**
     * @param  string  $clock  the start on the clock at the location, for example "18:30"
     * @param  int  $version  the version of the session that the user changed
     */
    public function __construct(
        public int $instructorId,
        public string $clock,
        public int $minutes,
        public int $version,
    ) {}
}
