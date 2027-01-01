<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

enum ProductType: string
{
    /** The member pays one time, and the credits are valid for a number of days. */
    case Package = 'package';
    /** The member pays for each membership month, and each month has its own group credits. */
    case Membership = 'membership';
}
