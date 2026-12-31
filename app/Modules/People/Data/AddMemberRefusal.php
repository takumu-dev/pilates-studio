<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum AddMemberRefusal: string implements RefusalReason
{
    case EmailTaken = 'people.refusals.email_taken';
}
