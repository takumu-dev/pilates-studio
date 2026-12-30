<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum MakeOwnerRefusal: string implements RefusalReason
{
    case NoAccount = 'people.refusals.no_account';
}
