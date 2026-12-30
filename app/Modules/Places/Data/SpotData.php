<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class SpotData
{
    public function __construct(
        public int $id,
        public SpotKind $kind,
        public string $label,
        public int $row,
        public int $column,
    ) {}
}
