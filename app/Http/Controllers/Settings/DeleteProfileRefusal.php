<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Support\RefusalReason;

enum DeleteProfileRefusal: string implements RefusalReason
{
    case HasBookingsOrCredits = 'settings.refusals.has_bookings_or_credits';
}
