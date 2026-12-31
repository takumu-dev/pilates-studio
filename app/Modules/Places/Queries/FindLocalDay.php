<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Models\Location;
use App\Support\LocalDay;
use Carbon\CarbonImmutable;

final readonly class FindLocalDay
{
    /**
     * @param  CarbonImmutable|null  $time  null for now
     * @return LocalDay the day of this time at the location
     */
    public function get(int $locationId, ?CarbonImmutable $time = null): LocalDay
    {
        return Location::query()->findOrFail($locationId)->localDay($time ?? CarbonImmutable::now());
    }
}
