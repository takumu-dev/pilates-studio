<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Concerns\ProfileValidationRules;
use App\Support\Language;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class AddMemberRequest extends FormRequest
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
            'home_location_id' => $this->homeLocationRules(),
            'language' => ['required', Rule::enum(Language::class)],
        ];
    }

    public function homeLocationId(): ?int
    {
        return $this->homeLocationIn($this->safe());
    }

    public function language(): Language
    {
        return Language::from($this->string('language')->value());
    }
}
