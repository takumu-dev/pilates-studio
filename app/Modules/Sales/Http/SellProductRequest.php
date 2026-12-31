<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http;

use Illuminate\Foundation\Http\FormRequest;

final class SellProductRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product' => ['required', 'integer', 'exists:products,id'],
            'location' => ['required', 'integer', 'max_digits:18'],
            // The price that the user saw on the page.
            'price' => ['required', 'integer', 'min:0', 'max_digits:15'],
            'sale_key' => ['required', 'uuid'],
        ];
    }
}
