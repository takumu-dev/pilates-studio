<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;
use Illuminate\Support\Facades\DB;

/**
 * Makes a member of a person who has an account. The history keeps only the roles of the team, because
 * a member has no right over the data of other people.
 */
final readonly class MakeMember
{
    public function handle(int $personId, ?int $homeLocationId): void
    {
        DB::transaction(function () use ($personId, $homeLocationId): void {
            User::query()->findOrFail($personId)->fill(['home_location_id' => $homeLocationId])->save();
            RoleAssignment::query()->firstOrCreate(['person_id' => $personId, 'role' => Role::Member]);
        });
    }
}
