<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\Access;
use App\Modules\People\Data\AddPersonToTeamRefusal;
use App\Modules\People\Data\Role;
use App\Modules\People\Data\TeamPerson;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\ListTeam;
use App\Modules\People\Roles\SaveRoles;
use App\Support\Language;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Adds a staff user or an instructor, and sends the invitation. A person who has an account, for
 * example a member, keeps it and gets the roles immediately. A manager can also add a person who
 * works at a different location, with the same roles.
 */
final readonly class AddPersonToTeam
{
    public function __construct(
        private FindAccess $findAccess,
        private ListTeam $listTeam,
        private ChangeRoles $changeRoles,
        private SaveRoles $saveRoles,
        private SendInvitation $sendInvitation,
    ) {}

    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     * @return bool true when an invitation goes out
     *
     * @throws Refusal
     */
    public function handle(int $userId, string $name, string $email, string $phone, array $roles, array $locationIds): bool
    {
        try {
            return DB::transaction(function () use ($userId, $name, $email, $phone, $roles, $locationIds): bool {
                $this->saveRoles->lockOwners();
                $person = User::query()->where('email', $email)->lockForUpdate()->first();

                if ($person !== null) {
                    $this->checkAccount($userId, $person);
                }

                $access = $person === null ? new Access([], []) : $this->findAccess->get($person->id);
                $isNew = $person?->password === null && $access->teamRoles() === [];
                $person ??= new User(['email' => $email, 'language' => Language::Indonesian]);

                // The front desk already asked an invited member for the name and the phone number.
                if ($isNew && ! $access->has(Role::Member)) {
                    $person->fill(['name' => $name, 'phone' => $phone])->save();
                }

                $this->changeRoles->handle($userId, $person->id, $roles, $locationIds);

                if ($isNew) {
                    $this->sendInvitation->handle($person->id);
                }

                return $isNew;
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(AddPersonToTeamRefusal::AlreadyInTeam);
        }
    }

    /**
     * A stranger can make an account with the email address of a different person. This account
     * must not get a role before the owner of the address confirms it.
     *
     * @throws Refusal
     */
    private function checkAccount(int $userId, User $person): void
    {
        if (array_any($this->listTeam->get($userId), fn (TeamPerson $other): bool => $other->id === $person->id)) {
            throw new Refusal(AddPersonToTeamRefusal::AlreadyInTeam);
        }

        if ($person->password !== null && ! $person->hasVerifiedEmail()) {
            throw new Refusal(AddPersonToTeamRefusal::EmailNotConfirmed);
        }
    }
}
