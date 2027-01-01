<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Support\RefusalReason;

enum CancelBookingRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'booking.refusals.not_own_location';
    case AlreadyCancelled = 'booking.refusals.already_cancelled';
    case SessionStarted = 'booking.refusals.cancel_after_start';
    case LimitPassed = 'booking.refusals.cancel_limit_passed';
}
