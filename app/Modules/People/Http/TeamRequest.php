<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Modules\People\Data\Role;
use App\Modules\Places\Queries\ListLocations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The roles and the own locations of a person. The action knows which of them the user can give.
 */
abstract class TeamRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function teamRules(): array
    {
        return [
            'roles' => ['required', 'array'],
            'roles.*' => [Rule::enum(Role::class)->except(Role::Member)],
            'locations' => ['array', Rule::requiredIf(! in_array(Role::Owner->value, $this->array('roles'), true))],
            'locations.*' => ['integer', Rule::in(array_column(resolve(ListLocations::class)->get(), 'id'))],
        ];
    }

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $role): ?Role => is_string($role) ? Role::tryFrom($role) : null,
            $this->array('roles'),
        )));
    }

    /**
     * @return list<int>
     */
    public function locationIds(): array
    {
        return array_values(array_map(
            fn (mixed $id): int => is_numeric($id) ? (int) $id : 0,
            $this->array('locations'),
        ));
    }
}
