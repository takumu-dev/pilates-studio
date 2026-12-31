<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\Places\Models\Location;

/**
 * Until the end of the transaction, nobody can change the location, for example its time zone. More
 * than one transaction can hold it at the same time. Read the location after this call.
 */
final readonly class HoldLocation
{
    public function handle(int $locationId): void
    {
        Location::query()->sharedLock()->findOrFail($locationId);
    }
}
