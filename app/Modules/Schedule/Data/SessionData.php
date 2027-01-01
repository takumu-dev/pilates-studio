<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use Carbon\CarbonImmutable;

final readonly class SessionData
{
    /**
     * @param  int  $version  a change of the session needs it
     */
    public function __construct(
        public int $id,
        public SessionKind $kind,
        public int $roomId,
        public string $classType,
        public int $classTypeId,
        public string $instructor,
        public int $instructorId,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public bool $isCancelled,
        public int $version,
    ) {}
}
