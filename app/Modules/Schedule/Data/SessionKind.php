<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Data;

/**
 * A group class uses the full room. A private session uses one spot of it.
 */
enum SessionKind: string
{
    case Group = 'group';
    case Private = 'private';
}
