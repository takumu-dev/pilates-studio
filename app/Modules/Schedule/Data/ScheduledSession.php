<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

/**
 * A session on the schedule, with the number of its spots and of its taken spots.
 */
final readonly class ScheduledSession
{
    public function __construct(
        public SessionData $session,
        public int $spots,
        public int $taken,
        public bool $hasStarted,
        public bool $hasEnded,
    ) {}
}
