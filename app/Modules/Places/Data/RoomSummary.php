<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class RoomSummary
{
    public function __construct(
        public int $id,
        public string $name,
        public int $reformers,
        public int $mats,
    ) {}
}
