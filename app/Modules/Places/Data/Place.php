<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

use App\Support\LocalDay;

/**
 * A location with its rooms.
 */
final readonly class Place
{
    /**
     * @param  LocalDay  $today  the day that it is now at the location
     * @param  list<RoomSummary>  $rooms
     */
    public function __construct(
        public int $id,
        public LocationDetails $details,
        public LocalDay $today,
        public array $rooms,
    ) {}
}
