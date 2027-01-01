<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Support\RefusalReason;

enum SaveBookingSettingsRefusal: string implements RefusalReason
{
    case SettingsChanged = 'booking.refusals.settings_changed';
}
