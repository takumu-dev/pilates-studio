<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use Carbon\CarbonImmutable;

/**
 * A person of the team, for the user who looks at the list.
 */
final readonly class TeamPerson
{
    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds  empty for an owner, who has all locations
     * @param  CarbonImmutable|null  $invitedAt  null when the person has a password
     * @param  bool  $canChangeRoles  false when the person also works at a location that is not of this user
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public array $roles,
        public array $locationIds,
        public bool $hasTwoFactor,
        public bool $needsTwoFactor,
        public ?CarbonImmutable $invitedAt,
        public bool $canChange,
        public bool $canChangeRoles,
    ) {}
}
