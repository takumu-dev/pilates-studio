<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

use App\Support\LocalDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Lang;
use IntlDateFormatter;
use IntlDatePatternGenerator;

/**
 * The three time zones of Indonesia. They have no summer time.
 */
enum TimeZone: string
{
    case Western = 'Asia/Jakarta';
    case Central = 'Asia/Makassar';
    case Eastern = 'Asia/Jayapura';

    /**
     * @param  string  $clock  a time on the clock at the location, for example "18:30"
     */
    public function toUtc(LocalDay $day, string $clock = '00:00'): CarbonImmutable
    {
        return CarbonImmutable::parse("{$day} {$clock}", $this->value)->utc();
    }

    /**
     * @return string the day at the location in the present language, for example "Sabtu, 2 Januari"
     */
    public function longDayText(CarbonImmutable $time): string
    {
        return $this->format($time, 'EEEEdMMMM');
    }

    /**
     * @return string the time on the clock at the location in the present language, for example "08.00 WIB"
     */
    public function clockText(CarbonImmutable $time): string
    {
        $name = match ($this) {
            self::Western => Lang::string('places.western'),
            self::Central => Lang::string('places.central'),
            self::Eastern => Lang::string('places.eastern'),
        };

        return "{$this->format($time, 'HHmm')} {$name}";
    }

    /**
     * The pages use the same formats, in localTime.ts.
     *
     * @param  string  $parts  the parts to show. The language gives their order and the signs between them.
     */
    private function format(CarbonImmutable $time, string $parts): string
    {
        $language = app()->getLocale();
        $pattern = new IntlDatePatternGenerator($language)->getBestPattern($parts);

        return (string) new IntlDateFormatter($language, timezone: $this->value, pattern: (string) $pattern)->format($time);
    }
}
