<?php

declare(strict_types=1);

namespace App\Modules\Credits\Data;

use App\Support\RefusalReason;

enum UseCreditRefusal: string implements RefusalReason
{
    case NoCredit = 'credits.refusals.no_credit';
}
