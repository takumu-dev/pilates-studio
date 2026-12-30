<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The languages of the pages and the emails. Each language has a folder in lang/.
 */
enum Language: string
{
    case Indonesian = 'id';
    case English = 'en';
}
