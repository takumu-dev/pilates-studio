<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\LinkMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\People\Data\InvitationRefusal;
use App\Modules\People\Queries\FindAccess;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Sends the link with which a person sets the first password. The email goes only to the address
 * of the account, so each person who has an old link can also ask for a new one.
 */
final readonly class SendInvitation
{
    private const int DAYS = 7;

    public function __construct(
        private SendMessage $sendMessage,
        private FindAccess $findAccess,
    ) {}

    /**
     * @throws Refusal
     */
    public function handle(int $personId): void
    {
        DB::transaction(function () use ($personId): void {
            $person = User::query()->lockForUpdate()->findOrFail($personId);

            if ($person->password !== null) {
                throw new Refusal(InvitationRefusal::AlreadyAccepted);
            }

            $person->forceFill(['invited_at' => now()])->save();

            $minutes = self::DAYS * 24 * 60;
            $link = URL::temporarySignedRoute('invitations.show', now()->addMinutes($minutes), [
                'person' => $person->id,
                'hash' => sha1($person->email),
            ]);

            $kind = $this->findAccess->get($person->id)->teamRoles() === []
                ? MessageKind::MemberInvitation
                : MessageKind::Invitation;

            $this->sendMessage->handle($person->id, new LinkMessage($kind, $link, $person->email, $minutes));
        });
    }
}
