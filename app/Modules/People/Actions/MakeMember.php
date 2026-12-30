<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;

/**
 * Each person who signs up is a member. The history does not keep this: nobody changed a right.
 */
final readonly class MakeMember
{
    public function handle(int $personId): void
    {
        RoleAssignment::query()->firstOrCreate(['person_id' => $personId, 'role' => Role::Member]);
    }
}
