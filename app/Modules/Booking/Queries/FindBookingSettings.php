<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Data\BookingSettings;
use App\Modules\Booking\Models\Settings;

final readonly class FindBookingSettings
{
    public function get(): BookingSettings
    {
        return Settings::query()->sole()->toData();
    }
}
