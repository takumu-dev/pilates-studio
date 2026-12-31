<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

/**
 * The three time zones of Indonesia. They have no summer time.
 */
enum TimeZone: string
{
    case Western = 'Asia/Jakarta';
    case Central = 'Asia/Makassar';
    case Eastern = 'Asia/Jayapura';
}
