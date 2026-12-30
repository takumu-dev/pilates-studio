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
     * @return array<mixed> the text for each key, for example "booking.booked". A text that the
     *                      language does not have is in the fallback language, as __() does it.
     */
    public static function all(string $locale): array
    {
        return [...self::ofLanguage(app()->getFallbackLocale()), ...self::ofLanguage($locale)];
    }

    /**
     * @return array<mixed>
     */
    private static function ofLanguage(string $locale): array
    {
        $texts = [];

        foreach (array_filter(File::glob(lang_path("{$locale}/*.php")), is_string(...)) as $file) {
            $texts[basename($file, '.php')] = File::getRequire($file);
        }

        return Arr::dot($texts);
    }
}
