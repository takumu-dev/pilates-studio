<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Modules\People\Data\ConsentData;
use App\Modules\People\Models\Consent;

/**
 * The newest consent of a person.
 */
final readonly class FindConsent
{
    public function get(int $personId): ?ConsentData
    {
        $consent = Consent::query()->where('person_id', $personId)->orderByDesc('privacy_version')->first();

        return $consent === null ? null : new ConsentData($consent->privacy_version, $consent->given_at);
    }
}
