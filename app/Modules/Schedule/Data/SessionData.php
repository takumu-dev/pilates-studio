<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use Carbon\CarbonImmutable;

final readonly class SessionData
{
    public function __construct(
        public int $id,
        public int $roomId,
        public string $classType,
        public string $instructor,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
