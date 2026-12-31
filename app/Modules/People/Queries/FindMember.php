<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;

final readonly class FindMember
{
    public function get(int $personId): ?MemberData
    {
        $person = User::query()
            ->whereIn('id', RoleAssignment::query()->select('person_id')->where('role', Role::Member))
            ->find($personId);

        return $person === null ? null : new MemberData(
            $person->id,
            $person->name,
            $person->email,
            $person->phone,
            $person->hasVerifiedEmail(),
        );
    }
}
