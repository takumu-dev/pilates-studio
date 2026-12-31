<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\Invitation;

/**
 * The invitation of a person who has no password yet. It is gone when the person accepted it, when
 * the person has no role now, and when the email address changed.
 */
final readonly class FindInvitation
{
    public function __construct(private FindAccess $findAccess) {}

    public function get(int $personId, string $emailHash): ?Invitation
    {
        $person = User::query()->find($personId);
        $access = $this->findAccess->get($personId);

        if (
            $person === null
            || $person->password !== null
            || $access->roles === []
            || ! hash_equals(sha1($person->email), $emailHash)
        ) {
            return null;
        }

        return new Invitation($person->name, $person->email, $access->roles, $access->locationIds);
    }
}
