<?php

declare(strict_types=1);

namespace App\Modules\Credits\Data;

enum CreditKind: string
{
    case Group = 'group';
    case Private = 'private';
}
