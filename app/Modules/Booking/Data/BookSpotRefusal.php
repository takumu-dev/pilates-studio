<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Support\RefusalReason;

enum BookSpotRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'booking.refusals.not_own_location';
    case SpotTaken = 'booking.refusals.spot_taken';
    case AlreadyBooked = 'booking.refusals.already_booked';
    case SpotNotInRoom = 'booking.refusals.spot_not_in_room';
    case NotGroupClass = 'booking.refusals.not_group_class';
    case SessionCancelled = 'booking.refusals.session_cancelled';
    case SessionChanged = 'booking.refusals.session_changed';
    case SessionStarted = 'booking.refusals.session_started';
    case NotOpenYet = 'booking.refusals.not_open_yet';
    case Overlaps = 'booking.refusals.overlaps';
    case LimitChanged = 'booking.refusals.book_limit_changed';
    case LimitPassed = 'booking.refusals.book_limit_passed';
}
