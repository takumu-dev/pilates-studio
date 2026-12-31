<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class SpotDetails
{
    public function __construct(
        public SpotKind $kind,
        public string $label,
        public int $row,
        public int $column,
    ) {}
}
