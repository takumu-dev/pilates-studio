<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Support\RefusalReason;

enum BookSpotRefusal: string implements RefusalReason
{
    case SpotTaken = 'booking.refusals.spot_taken';
    case AlreadyBooked = 'booking.refusals.already_booked';
    case SpotNotInRoom = 'booking.refusals.spot_not_in_room';
    case SessionCancelled = 'booking.refusals.session_cancelled';
    case SessionChanged = 'booking.refusals.session_changed';
    case SessionStarted = 'booking.refusals.session_started';
}
