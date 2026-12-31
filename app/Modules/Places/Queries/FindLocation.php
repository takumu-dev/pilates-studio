<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Data\LocationDetails;
use App\Modules\Places\Models\Location;

final readonly class FindLocation
{
    public function get(int $locationId): LocationDetails
    {
        return Location::query()->findOrFail($locationId)->toDetails();
    }
}
