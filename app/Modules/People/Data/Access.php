<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * The roles and the own locations of one person. An owner has all locations.
 */
final readonly class Access
{
    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     */
    public function __construct(
        public array $roles,
        public array $locationIds,
    ) {}

    public function has(Role $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    /**
     * Without a location, the answer is yes when the person can do this at one or more locations.
     */
    public function may(Permission $permission, ?int $locationId = null): bool
    {
        return array_any($permission->roles(), $this->has(...))
            && ($locationId === null || $this->worksAt($locationId));
    }

    public function worksAt(int $locationId): bool
    {
        return $this->has(Role::Owner) || in_array($locationId, $this->locationIds, true);
    }

    /**
     * @return list<Role>
     */
    public function teamRoles(): array
    {
        return array_values(array_filter($this->roles, fn (Role $role): bool => $role->isInTeam()));
    }

    /**
     * A person who does not work in the studio, for example after the last day of work, can only use
     * the pages of a member.
     */
    public function usesMemberPages(): bool
    {
        return $this->has(Role::Member) || $this->teamRoles() === [];
    }

    public function needsTwoFactor(): bool
    {
        return array_any($this->roles, fn (Role $role): bool => $role->needsTwoFactor());
    }
}
