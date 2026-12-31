<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\InstructorData;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\OwnLocation;
use App\Modules\People\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Builder;

final readonly class ListInstructors
{
    /**
     * @return list<InstructorData> the instructors who can teach at this location. An owner has all locations.
     */
    public function get(int $locationId): array
    {
        $withRole = fn (Role $role): Builder => RoleAssignment::query()->where('role', $role)->select('person_id');

        return array_values(User::query()
            ->whereIn('id', $withRole(Role::Instructor))
            ->where(fn (Builder $query) => $query
                ->whereIn('id', OwnLocation::query()->where('location_id', $locationId)->select('person_id'))
                ->orWhereIn('id', $withRole(Role::Owner)))
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (User $person): InstructorData => new InstructorData($person->id, $person->name))
            ->all());
    }
}
