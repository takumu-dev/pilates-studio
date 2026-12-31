<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use App\Support\RefusalReason;

/**
 * The first cases are also for a cancel.
 */
enum ChangeSessionRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'schedule.refusals.not_own_location';
    case Cancelled = 'schedule.refusals.cancelled';
    case Started = 'schedule.refusals.started';
    case HasBookings = 'schedule.refusals.has_bookings';
    case SessionChanged = 'schedule.refusals.session_changed';
    case NotInstructorHere = 'schedule.refusals.not_instructor_here';
    case Overlaps = 'schedule.refusals.overlaps';
    case StartInPast = 'schedule.refusals.start_in_past';
    case SavedAtSameTime = 'schedule.refusals.saved_at_same_time';
}
