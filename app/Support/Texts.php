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

        foreach (File::files(lang_path($locale)) as $file) {
            $texts[$file->getBasename('.php')] = File::getRequire($file->getPathname());
        }

        return Arr::dot($texts);
    }
}
