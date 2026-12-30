<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use Illuminate\Contracts\Validation\ValidationRule;

final class ChangePersonRequest extends TeamRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->teamRules();
    }
}
