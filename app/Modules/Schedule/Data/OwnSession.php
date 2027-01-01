<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use App\Modules\Places\Data\LocationData;

/**
 * A session in the list of its instructor, who can work at more than one location.
 */
final readonly class OwnSession
{
    public function __construct(
        public SessionData $session,
        public LocationData $location,
        public string $roomName,
        public int $spots,
        public int $taken,
    ) {}
}
