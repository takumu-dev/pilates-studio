<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;
use App\Modules\People\Data\RemindMemberRefusal;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Sends the email again that a member needs before the first booking: the invitation, or the email
 * check for a member who signed up.
 */
final readonly class RemindMember
{
    public function __construct(private SendInvitation $sendInvitation) {}

    /**
     * @throws Refusal
     */
    public function handle(int $memberId): void
    {
        DB::transaction(function () use ($memberId): void {
            $member = User::query()->lockForUpdate()->findOrFail($memberId);

            if ($member->hasVerifiedEmail()) {
                throw new Refusal(RemindMemberRefusal::EmailConfirmed);
            }

            if ($member->password === null) {
                $this->sendInvitation->handle($memberId);
            } else {
                $member->sendEmailVerificationNotification();
            }
        });
    }
}
