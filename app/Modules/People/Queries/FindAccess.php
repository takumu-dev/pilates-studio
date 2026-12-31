<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Modules\People\Data\Access;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\OwnLocation;
use App\Modules\People\Models\RoleAssignment;

final readonly class FindAccess
{
    public function get(int $personId): Access
    {
        $assignments = RoleAssignment::query()->where('person_id', $personId)->get();

        return new Access(
            array_values(array_filter(Role::cases(), fn (Role $role): bool => $assignments->contains('role', $role))),
            array_values(OwnLocation::query()->where('person_id', $personId)->orderBy('location_id')->get()
                ->map(fn (OwnLocation $own): int => $own->location_id)->all()),
        );
    }
}
