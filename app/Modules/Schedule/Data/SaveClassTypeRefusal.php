<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

use App\Support\RefusalReason;

enum SaveClassTypeRefusal: string implements RefusalReason
{
    case NameTaken = 'schedule.refusals.class_type_name_taken';
}
