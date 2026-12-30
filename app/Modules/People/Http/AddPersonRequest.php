<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

final class AddPersonRequest extends TeamRequest
{
    use ProfileValidationRules;

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower($this->string('email')->value())]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', ...$this->phoneRules()],
            ...$this->teamRules(),
        ];
    }
}
