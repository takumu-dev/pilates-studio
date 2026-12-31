<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\AddMemberRefusal;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Support\Language;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Adds a member at the front desk, and sends the invitation. The studio can sell to the member and
 * book for the member immediately. A person who has an account, for example an instructor, keeps it
 * and becomes a member too.
 */
final readonly class AddMember
{
    public function __construct(
        private FindAccess $findAccess,
        private MakeMember $makeMember,
        private SendInvitation $sendInvitation,
    ) {}

    /**
     * @return bool true when an invitation goes out
     *
     * @throws Refusal
     */
    public function handle(string $name, string $email, string $phone, ?int $homeLocationId, Language $language): bool
    {
        try {
            return DB::transaction(function () use ($name, $email, $phone, $homeLocationId, $language): bool {
                $person = User::query()->where('email', $email)->lockForUpdate()->first();
                $roles = $person === null ? [] : $this->findAccess->get($person->id)->roles;

                if (in_array(Role::Member, $roles, true)) {
                    throw new Refusal(AddMemberRefusal::EmailTaken);
                }

                // A person who left the team before the first password has an account that nobody used.
                $isNew = $person === null || ($person->password === null && $roles === []);
                $person ??= new User(['email' => $email]);

                if ($isNew) {
                    $person->fill(['name' => $name, 'phone' => $phone, 'language' => $language])->save();
                }

                $this->makeMember->handle($person->id, $homeLocationId);

                if ($isNew) {
                    $this->sendInvitation->handle($person->id);
                }

                return $isNew;
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(AddMemberRefusal::EmailTaken);
        }
    }
}
