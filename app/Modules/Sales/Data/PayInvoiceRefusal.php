<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\RefusalReason;

enum PayInvoiceRefusal: string implements RefusalReason
{
    case AlreadyPaid = 'sales.refusals.already_paid';
}
