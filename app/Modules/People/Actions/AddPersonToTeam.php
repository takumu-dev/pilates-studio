<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\AddPersonRefusal;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Support\Language;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Adds a staff user or an instructor, and sends the invitation. A person who has an account, for
 * example a member, keeps it and gets the roles immediately.
 */
final readonly class AddPersonToTeam
{
    public function __construct(
        private FindAccess $findAccess,
        private ChangeRoles $changeRoles,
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
                $person = User::query()->where('email', $email)->lockForUpdate()->first();

                if ($person !== null) {
                    $this->checkAccount($person);
                }

                $person ??= new User(['email' => $email, 'language' => Language::Indonesian]);
                $isNew = $person->password === null;

                if ($isNew) {
                    $person->fill(['name' => $name, 'phone' => $phone])->save();
                }

                $this->changeRoles->handle($userId, $person->id, $roles, $locationIds);

                if ($isNew) {
                    $this->sendInvitation->handle($person->id);
                }

                return $isNew;
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(AddPersonRefusal::AlreadyInTeam);
        }
    }

    /**
     * A stranger can make an account with the email address of a different person. This account
     * must not get a role before the owner of the address confirms it.
     *
     * @throws Refusal
     */
    private function checkAccount(User $person): void
    {
        if ($this->findAccess->get($person->id)->teamRoles() !== []) {
            throw new Refusal(AddPersonRefusal::AlreadyInTeam);
        }

        if ($person->password !== null && ! $person->hasVerifiedEmail()) {
            throw new Refusal(AddPersonRefusal::EmailNotConfirmed);
        }
    }
}
