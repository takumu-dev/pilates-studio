<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum RemindMemberRefusal: string implements RefusalReason
{
    case EmailConfirmed = 'people.refusals.email_confirmed';
}
