<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use Illuminate\Foundation\Http\FormRequest;

final class BookSpotRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['spot_id' => ['required', 'integer'], 'version' => ['required', 'integer']];
    }
}
