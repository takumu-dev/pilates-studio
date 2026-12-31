<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberData;
use App\Modules\People\Data\Role;

final readonly class FindMember
{
    public function __construct(private FindAccess $findAccess) {}

    /**
     * @return MemberData|null null when nobody has this number, or when the person is not a member
     */
    public function get(int $personId): ?MemberData
    {
        $user = User::query()->find($personId);

        if ($user === null || ! $this->findAccess->get($personId)->has(Role::Member)) {
            return null;
        }

        return new MemberData(
            $user->id,
            $user->name,
            $user->email,
            $user->phone,
            $user->home_location_id,
            $user->hasVerifiedEmail(),
        );
    }
}
