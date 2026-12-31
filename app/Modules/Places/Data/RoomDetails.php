<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

/**
 * The name and the full room map, as a form gives them.
 */
final readonly class RoomDetails
{
    /**
     * @param  list<SpotDetails>  $spots  not more than one at a position
     */
    public function __construct(
        public string $name,
        public int $rows,
        public int $columns,
        public array $spots,
    ) {}
}
