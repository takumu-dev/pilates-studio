<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * The texts of all modules, for the pages. PHP code uses __().
 */
final class Texts
{
    /**
     * @return array<mixed> the text for each key, for example "booking.booked"
     */
    public static function all(string $locale): array
    {
        $texts = [];

        foreach (array_filter(File::glob(lang_path("{$locale}/*.php")), is_string(...)) as $file) {
            $texts[basename($file, '.php')] = File::getRequire($file);
        }

        // No page uses these: the server makes the emails and the errors of a form.
        unset($texts['messages'], $texts['validation']);

        return Arr::dot($texts);
    }
}
