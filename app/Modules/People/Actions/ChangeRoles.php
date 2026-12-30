<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\Access;
use App\Modules\People\Data\ChangeRolesRefusal;
use App\Modules\People\Data\Permission;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Roles\SaveRoles;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * An owner can give each role at each location. A manager can give the roles front desk and
 * instructor at the own locations. When the person also works at a different location, a manager
 * can change only the own locations: a role is for all locations of the person.
 */
final readonly class ChangeRoles
{
    public function __construct(
        private FindAccess $findAccess,
        private SaveRoles $saveRoles,
    ) {}

    /**
     * Without a role, the person leaves the team.
     *
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $personId, array $roles, array $locationIds): void
    {
        DB::transaction(function () use ($userId, $personId, $roles, $locationIds): void {
            $this->saveRoles->lockOwners();
            User::query()->lockForUpdate()->findOrFail($personId);

            $user = $this->findAccess->get($userId);

            if (! $user->has(Role::Owner)) {
                [$roles, $locationIds] = $this->limit($user, $this->findAccess->get($personId), $roles, $locationIds);
            }

            $this->saveRoles->handle($personId, $roles, $locationIds, $userId);
        });
    }

    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     * @return array{list<Role>, list<int>} what the change of a manager really does
     *
     * @throws Refusal
     */
    private function limit(Access $manager, Access $person, array $roles, array $locationIds): array
    {
        $isOwn = fn (int $locationId): bool => $manager->may(Permission::ManageTeam, $locationId);

        if ($person->needsTwoFactor() || array_any($roles, fn (Role $role): bool => $role->needsTwoFactor())) {
            throw new Refusal(ChangeRolesRefusal::OnlyOwnerForManagers);
        }

        if (
            ! array_all($locationIds, $isOwn)
            || ($person->teamRoles() !== [] && ! array_any($person->locationIds, $isOwn))
            || ! $manager->may(Permission::ManageTeam)
        ) {
            throw new Refusal(ChangeRolesRefusal::NotOwnLocation);
        }

        $elsewhere = array_values(array_filter($person->locationIds, fn (int $id): bool => ! $isOwn($id)));

        if ($elsewhere === []) {
            return [$roles, $locationIds];
        }

        $isSame = count($roles) === count($person->teamRoles()) && array_all($roles, $person->has(...));

        if ($roles !== [] && ! $isSame) {
            throw new Refusal(ChangeRolesRefusal::WorksElsewhere);
        }

        return [$person->teamRoles(), [...$elsewhere, ...($roles === [] ? [] : $locationIds)]];
    }
}
