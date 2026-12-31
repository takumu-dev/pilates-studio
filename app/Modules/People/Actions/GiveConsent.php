<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Models\Consent;

/**
 * Saves that a person agreed to the privacy text of today. The first date stays when the person
 * sends the form two times.
 */
final readonly class GiveConsent
{
    public function handle(int $personId): void
    {
        Consent::query()->insertOrIgnore([
            'person_id' => $personId,
            'privacy_version' => PrivacyText::VERSION,
            'given_at' => now(),
        ]);
    }
}
