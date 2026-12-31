<?php

declare(strict_types=1);

namespace App\Modules\People\Roles;

use App\Models\User;
use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\Access;
use App\Modules\People\Data\ChangeKind;
use App\Modules\People\Data\ChangeRolesRefusal;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\OwnLocation;
use App\Modules\People\Models\RoleAssignment;
use App\Modules\People\Queries\FindAccess;
use App\Support\Refusal;

/**
 * Saves the roles of the team and the own locations of one person, and writes the history. The
 * caller has the transaction and the lock, and knows if the user can make this change.
 */
final readonly class SaveRoles
{
    public function __construct(
        private FindAccess $findAccess,
        private RecordChange $recordChange,
    ) {}

    /**
     * Two owners can remove each other at the same time. This lock makes the second one wait.
     */
    public function lockOwners(): void
    {
        RoleAssignment::query()->where('role', Role::Owner)->orderBy('id')->lockForUpdate()->get();
    }

    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     *
     * @throws Refusal
     */
    public function handle(int $personId, array $roles, array $locationIds, ?int $changedById): void
    {
        $before = $this->findAccess->get($personId);
        $after = $this->clean($roles, $locationIds);

        if ($before->teamRoles() === $after->roles && $before->locationIds === $after->locationIds) {
            return;
        }

        if ($after->roles !== [] && ! $after->has(Role::Owner) && $after->locationIds === []) {
            throw new Refusal(ChangeRolesRefusal::NoLocation);
        }

        if (
            $before->has(Role::Owner) && ! $after->has(Role::Owner)
            && ! $this->hasOtherOwner($personId)
        ) {
            throw new Refusal(ChangeRolesRefusal::LastOwner);
        }

        RoleAssignment::query()->where('person_id', $personId)->where('role', '!=', Role::Member)->delete();
        OwnLocation::query()->where('person_id', $personId)->delete();

        foreach ($after->roles as $role) {
            RoleAssignment::query()->create(['person_id' => $personId, 'role' => $role]);
        }

        foreach ($after->locationIds as $locationId) {
            OwnLocation::query()->create(['person_id' => $personId, 'location_id' => $locationId]);
        }

        $this->recordChange->handle(
            ChangeKind::Roles,
            $changedById,
            $personId,
            $this->value($before->teamRoles(), $before->locationIds),
            $this->value($after->roles, $after->locationIds),
        );
    }

    /**
     * An owner who did not accept the invitation yet cannot help the studio.
     */
    private function hasOtherOwner(int $personId): bool
    {
        $ownerIds = RoleAssignment::query()->where('role', Role::Owner)->where('person_id', '!=', $personId)->pluck('person_id');

        return User::query()->whereIn('id', $ownerIds)->whereNotNull('password')->exists();
    }

    /**
     * An owner has all locations, and a person without a role has no location.
     *
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     */
    private function clean(array $roles, array $locationIds): Access
    {
        $roles = array_values(array_filter(
            Role::cases(),
            fn (Role $role): bool => $role->isInTeam() && in_array($role, $roles, true),
        ));
        $locationIds = array_unique($locationIds);
        sort($locationIds);

        return new Access($roles, $roles === [] || in_array(Role::Owner, $roles, true) ? [] : $locationIds);
    }

    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     * @return array{roles: list<string>, locationIds: list<int>}
     */
    private function value(array $roles, array $locationIds): array
    {
        return [
            'roles' => array_map(fn (Role $role): string => $role->value, $roles),
            'locationIds' => $locationIds,
        ];
    }
}
