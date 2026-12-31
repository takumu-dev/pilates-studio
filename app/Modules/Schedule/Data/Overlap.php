<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

/**
 * A session cannot have this time, because the instructor or the room has a different session.
 */
final readonly class Overlap
{
    public function __construct(
        public TimeSpan $time,
        public OverlapKind $kind,
        public SessionData $other,
        public string $otherRoom,
        public string $otherLocation,
    ) {}
}
