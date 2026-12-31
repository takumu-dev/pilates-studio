<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        if (config()->boolean('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()?->id),
            'phone' => ['nullable', ...$this->phoneRules()],
            // Only a member has a home location.
            'home_location_id' => $this->isMember() ? ['sometimes', ...$this->homeLocationRules()] : ['exclude'],
        ];
    }

    private function isMember(): bool
    {
        $user = $this->user();

        return $user !== null && resolve(FindAccess::class)->get($user->id)->has(Role::Member);
    }
}
