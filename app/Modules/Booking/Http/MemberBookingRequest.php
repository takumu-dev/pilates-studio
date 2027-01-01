<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use Illuminate\Foundation\Http\FormRequest;

final class MemberBookingRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['member_id' => ['required', 'integer'], ...new BookSpotRequest()->rules()];
    }
}
