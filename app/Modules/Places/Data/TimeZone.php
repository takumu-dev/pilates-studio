<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

use App\Support\LocalDay;
use Carbon\CarbonImmutable;

/**
 * The three time zones of Indonesia. They have no summer time.
 */
enum TimeZone: string
{
    case Western = 'Asia/Jakarta';
    case Central = 'Asia/Makassar';
    case Eastern = 'Asia/Jayapura';

    /**
     * @param  string  $clock  a time on the clock at the location, for example "18:30"
     */
    public function toUtc(LocalDay $day, string $clock = '00:00'): CarbonImmutable
    {
        return CarbonImmutable::parse("{$day} {$clock}", $this->value)->utc();
    }
}
