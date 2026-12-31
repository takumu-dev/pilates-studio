<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class RoomData
{
    /**
     * @param  int  $version  a change of the room needs it
     * @param  list<SpotData>  $spots  in the order of the rows and columns
     */
    public function __construct(
        public int $id,
        public string $name,
        public LocationData $location,
        public int $rows,
        public int $columns,
        public int $version,
        public array $spots,
    ) {}
}
