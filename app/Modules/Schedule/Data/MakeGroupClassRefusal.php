<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use App\Support\RefusalReason;

enum MakeGroupClassRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'schedule.refusals.not_own_location';
    case NotInstructorHere = 'schedule.refusals.not_instructor_here';
    case Overlaps = 'schedule.refusals.overlaps';
    case StartInPast = 'schedule.refusals.start_in_past';
    case RepeatTooLong = 'schedule.refusals.repeat_too_long';
    case SavedAtSameTime = 'schedule.refusals.saved_at_same_time';
}
