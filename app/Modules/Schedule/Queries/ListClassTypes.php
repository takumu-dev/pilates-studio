<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Schedule\Data\ClassTypeData;
use App\Modules\Schedule\Models\ClassType;

final readonly class ListClassTypes
{
    /**
     * @return list<ClassTypeData>
     */
    public function get(): array
    {
        return array_values(ClassType::query()->orderBy('name')->get()
            ->map(fn (ClassType $type): ClassTypeData => new ClassTypeData($type->id, $type->name, $type->minutes))
            ->all());
    }
}
