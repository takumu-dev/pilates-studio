<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use Illuminate\Foundation\Http\FormRequest;

final class CancelSessionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['version' => ['required', 'integer']];
    }
}
