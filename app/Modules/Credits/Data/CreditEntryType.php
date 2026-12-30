<?php

declare(strict_types=1);

namespace App\Modules\Credits\Data;

enum CreditEntryType: string
{
    case Added = 'added';
    case Used = 'used';
    case Returned = 'returned';
    case Expired = 'expired';
    case Removed = 'removed';
}
