<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;

/**
 * Staff can find each member of the business, also a member of a different location.
 */
final readonly class ListMembers
{
    private const int LIMIT = 20;

    /**
     * @param  string  $search  a part of the name, the email address or the phone number
     * @return list<MemberData>
     */
    public function get(string $search): array
    {
        $part = '%'.addcslashes($search, '\\%_').'%';

        return array_values(User::query()
            ->whereIn('id', RoleAssignment::query()->select('person_id')->where('role', Role::Member))
            ->where(fn ($query) => $query
                ->whereLike('name', $part)
                ->orWhereLike('email', $part)
                ->orWhereLike('phone', $part))
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (User $person): MemberData => new MemberData(
                $person->id,
                $person->name,
                $person->email,
                $person->phone,
                $person->hasVerifiedEmail(),
            ))
            ->all());
    }
}
