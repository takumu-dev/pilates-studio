<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberAccount;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;

final readonly class FindMemberAccount
{
    public function __construct(private FindConsent $findConsent) {}

    public function get(int $memberId): MemberAccount
    {
        $user = User::query()->findOrFail($memberId);

        return new MemberAccount(
            $user->language,
            $user->password === null,
            $this->findConsent->get($memberId)?->givenAt,
            RoleAssignment::query()->where('person_id', $memberId)->where('role', Role::Member)->first()?->created_at,
        );
    }
}
