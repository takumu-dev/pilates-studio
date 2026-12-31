<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\InvitationRefusal;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/**
 * The link came by email, so the email address is correct.
 */
final readonly class AcceptInvitation
{
    public function __construct(private GiveConsent $giveConsent) {}

    /**
     * @param  bool  $hasConsent  true when the person agreed to the privacy text in the same form
     *
     * @throws Refusal
     */
    public function handle(int $personId, #[SensitiveParameter] string $password, bool $hasConsent): void
    {
        DB::transaction(function () use ($personId, $password, $hasConsent): void {
            $person = User::query()->lockForUpdate()->findOrFail($personId);

            if ($person->password !== null) {
                throw new Refusal(InvitationRefusal::AlreadyAccepted);
            }

            $person->forceFill(['password' => $password, 'email_verified_at' => now()])->save();

            if ($hasConsent) {
                $this->giveConsent->handle($personId);
            }
        });
    }
}
