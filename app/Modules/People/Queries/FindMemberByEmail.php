<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\MemberData;

final readonly class FindMemberByEmail
{
    public function __construct(private FindMember $findMember) {}

    public function get(string $email): ?MemberData
    {
        $user = User::query()->where('email', $email)->first();

        return $user === null ? null : $this->findMember->get($user->id);
    }
}
