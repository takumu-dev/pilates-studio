<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\RefusalReason;

enum SellProductRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'sales.refusals.not_own_location';
    case NotOnSale = 'sales.refusals.not_on_sale';
    case ProductChanged = 'sales.refusals.product_changed';
    case AlreadySold = 'sales.refusals.already_sold';
}
