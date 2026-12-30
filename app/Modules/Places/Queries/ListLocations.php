<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Models\Location;

final readonly class ListLocations
{
    /**
     * @return list<LocationData>
     */
    public function get(): array
    {
        return array_values(Location::query()->orderBy('id')->get()
            ->map(fn (Location $location): LocationData => $location->toData())->all());
    }
}
