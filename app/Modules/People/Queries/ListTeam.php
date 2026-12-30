<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\Access;
use App\Modules\People\Data\Permission;
use App\Modules\People\Data\Role;
use App\Modules\People\Data\TeamPerson;
use App\Modules\People\Models\OwnLocation;
use App\Modules\People\Models\RoleAssignment;

/**
 * An owner sees the full team. A manager sees the people of the own locations, without the owners.
 */
final readonly class ListTeam
{
    public function __construct(private FindAccess $findAccess) {}

    /**
     * @return list<TeamPerson>
     */
    public function get(int $userId): array
    {
        $user = $this->findAccess->get($userId);

        if (! $user->may(Permission::ManageTeam)) {
            return [];
        }

        $roles = RoleAssignment::query()->where('role', '!=', Role::Member)->get()->groupBy('person_id');
        $locations = OwnLocation::query()->orderBy('location_id')->get()->groupBy('person_id');
        $team = [];

        foreach (User::query()->whereIn('id', $roles->keys())->orderBy('name')->orderBy('id')->get() as $person) {
            $access = new Access(
                array_values(array_filter(
                    Role::cases(),
                    fn (Role $role): bool => $roles->get($person->id)?->contains('role', $role) === true,
                )),
                array_values(($locations->get($person->id) ?? collect())
                    ->map(fn (OwnLocation $own): int => $own->location_id)->all()),
            );

            if ($this->isVisible($user, $access)) {
                $team[] = $this->person($user, $person, $access);
            }
        }

        $rank = fn (TeamPerson $person): int => (int) array_search($person->roles[0], Role::cases(), true);
        usort($team, fn (TeamPerson $a, TeamPerson $b): int => $rank($a) <=> $rank($b));

        return $team;
    }

    private function isVisible(Access $user, Access $person): bool
    {
        return $user->may(Permission::ManageManagers)
            || (! $person->has(Role::Owner) && array_any($person->locationIds, $user->worksAt(...)));
    }

    private function person(Access $user, User $person, Access $access): TeamPerson
    {
        $canChange = $user->may(Permission::ManageManagers) || ! $access->needsTwoFactor();

        return new TeamPerson(
            $person->id,
            $person->name,
            $person->email,
            $access->roles,
            $access->has(Role::Owner) ? [] : $access->locationIds,
            $person->hasEnabledTwoFactorAuthentication(),
            $access->needsTwoFactor(),
            $person->password === null ? $person->invited_at : null,
            $canChange,
            $canChange && array_all($access->locationIds, $user->worksAt(...)),
        );
    }
}
