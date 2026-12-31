<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(bool $isTypedTwice = true): array
    {
        return ['required', 'string', Password::default(), ...($isTypedTwice ? ['confirmed'] : [])];
    }

    /**
     * The help below the field of a new password. It says all that the rules ask for.
     */
    protected function passwordHelp(): string
    {
        $rules = Password::defaults()->appliedRules();

        return $rules['symbols'] === true
            ? Lang::string('auth.password_help_strong', ['min' => $rules['min']])
            : Lang::string('auth.password_help', ['min' => $rules['min']]);
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }
}
