<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use Carbon\CarbonImmutable;

final readonly class ChangeData
{
    /**
     * @param  string|null  $changedBy  null when the application made the change
     * @param  array<mixed>  $oldValue
     * @param  array<mixed>  $newValue
     */
    public function __construct(
        public int $id,
        public ChangeKind $kind,
        public CarbonImmutable $changedAt,
        public ?string $changedBy,
        public ?string $person,
        public array $oldValue,
        public array $newValue,
    ) {}
}
