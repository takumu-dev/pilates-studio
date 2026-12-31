<?php

declare(strict_types=1);

namespace App\Modules\Payments\Data;

use App\Support\RefusalReason;

enum RecordPaymentRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'payments.refusals.not_own_location';
}
