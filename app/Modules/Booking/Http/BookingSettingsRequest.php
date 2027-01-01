<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Modules\Booking\Data\BookingSettings;
use Illuminate\Foundation\Http\FormRequest;

final class BookingSettingsRequest extends FormRequest
{
    public const int MAX_CANCEL_HOURS = 168;

    public const int MAX_DAYS_AHEAD = 90;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'cancel_hours' => ['required', 'integer', 'between:0,'.self::MAX_CANCEL_HOURS],
            'days_ahead' => ['required', 'integer', 'between:1,'.self::MAX_DAYS_AHEAD],
            'version' => ['required', 'integer'],
        ];
    }

    public function settings(): BookingSettings
    {
        return new BookingSettings($this->integer('cancel_hours'), $this->integer('days_ahead'), $this->integer('version'));
    }
}
