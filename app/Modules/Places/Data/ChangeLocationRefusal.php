<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

use App\Support\RefusalReason;

enum ChangeLocationRefusal: string implements RefusalReason
{
    case CodeTaken = 'places.refusals.code_taken';
    case LocationChanged = 'places.refusals.location_changed';
    case HasSessions = 'places.refusals.has_sessions';
}
