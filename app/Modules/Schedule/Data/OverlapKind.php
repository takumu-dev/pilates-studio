<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

enum OverlapKind: string
{
    case Instructor = 'instructor';
    case Room = 'room';
}
