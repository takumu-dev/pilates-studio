<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\User;
use App\Modules\Places\Queries\ListLocations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * For example 0812 5550 0175 or +62 812 5550 0175.
     *
     * @return list<string>
     */
    protected function phoneRules(): array
    {
        return ['string', 'max:30', 'regex:/^\+?[0-9]([ -]?[0-9]){6,14}$/'];
    }

    /**
     * A new studio has no location: the owner makes an account first, and then adds the locations.
     *
     * @return list<In|string>
     */
    protected function homeLocationRules(): array
    {
        $locationIds = array_column(resolve(ListLocations::class)->get(), 'id');

        return $locationIds === [] ? ['exclude'] : ['required', 'integer', Rule::in($locationIds)];
    }

    protected function homeLocationIn(ValidatedInput $data): ?int
    {
        return $data->has('home_location_id') ? $data->integer('home_location_id') : null;
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
