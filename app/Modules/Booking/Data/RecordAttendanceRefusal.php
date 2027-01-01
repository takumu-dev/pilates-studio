<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Support\RefusalReason;

enum RecordAttendanceRefusal: string implements RefusalReason
{
    case NotOwnSession = 'booking.refusals.not_own_session';
    case NotStarted = 'booking.refusals.not_started';
    case NotActive = 'booking.refusals.already_cancelled';
}
