<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\MakeOwnerRefusal;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Roles\SaveRoles;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Makes the first owner of a new installation. After this, the owner adds the other people on the
 * page of the team.
 */
final readonly class MakeOwner
{
    public function __construct(
        private FindAccess $findAccess,
        private SaveRoles $saveRoles,
    ) {}

    /**
     * @throws Refusal
     */
    public function handle(string $email): void
    {
        DB::transaction(function () use ($email): void {
            $this->saveRoles->lockOwners();
            $person = User::query()->where('email', $email)->whereNotNull('email_verified_at')->lockForUpdate()->first()
                ?? throw new Refusal(MakeOwnerRefusal::NoAccount);

            $this->saveRoles->handle($person->id, [Role::Owner, ...$this->findAccess->get($person->id)->teamRoles()], [], null);
        });
    }
}
