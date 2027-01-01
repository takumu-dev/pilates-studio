<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\RefusalReason;

enum SaveProductRefusal: string implements RefusalReason
{
    case TypeStays = 'sales.refusals.type_stays';
}
