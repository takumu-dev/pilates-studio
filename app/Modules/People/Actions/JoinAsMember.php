<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use Illuminate\Support\Facades\DB;

/**
 * A person with an account agrees to the privacy text and becomes a member.
 */
final readonly class JoinAsMember
{
    public function __construct(
        private MakeMember $makeMember,
        private GiveConsent $giveConsent,
    ) {}

    public function handle(int $personId, ?int $homeLocationId): void
    {
        DB::transaction(function () use ($personId, $homeLocationId): void {
            $this->makeMember->handle($personId, $homeLocationId);
            $this->giveConsent->handle($personId);
        });
    }
}
