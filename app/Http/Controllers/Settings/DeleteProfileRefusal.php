<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Support\RefusalReason;

enum DeleteProfileRefusal: string implements RefusalReason
{
    case AccountInUse = 'settings.refusals.account_in_use';
}
