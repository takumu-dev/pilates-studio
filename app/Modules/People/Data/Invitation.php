<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

final readonly class Invitation
{
    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     */
    public function __construct(
        public string $name,
        public string $email,
        public array $roles,
        public array $locationIds,
    ) {}

    /**
     * A member gives consent with the first password. A person of the team who is also a member
     * gives it before the first booking.
     */
    public function needsConsent(): bool
    {
        return $this->roles === [Role::Member];
    }
}
