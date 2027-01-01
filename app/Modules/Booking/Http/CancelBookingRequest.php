<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use Illuminate\Foundation\Http\FormRequest;

final class CancelBookingRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        // What the page said before the confirmation.
        return ['expects_credit' => ['required', 'boolean']];
    }
}
