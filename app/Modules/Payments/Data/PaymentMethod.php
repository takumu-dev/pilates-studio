<?php

declare(strict_types=1);

namespace App\Modules\Payments\Data;

enum PaymentMethod: string
{
    case FrontDesk = 'front_desk';
}
