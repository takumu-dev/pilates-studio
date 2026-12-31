<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum InvitationRefusal: string implements RefusalReason
{
    case AlreadyAccepted = 'people.refusals.already_accepted';
}
