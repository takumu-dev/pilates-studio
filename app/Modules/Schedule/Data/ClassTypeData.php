<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

final readonly class ClassTypeData
{
    /**
     * @param  int  $minutes  the usual length
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $minutes,
    ) {}
}
