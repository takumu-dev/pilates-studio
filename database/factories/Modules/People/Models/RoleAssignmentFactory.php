<?php

declare(strict_types=1);

namespace Database\Factories\Modules\People\Models;

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\People\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleAssignment>
 */
final class RoleAssignmentFactory extends Factory
{
    #[\Override]
    protected $model = RoleAssignment::class;

    /**
     * @return array<model-property<RoleAssignment>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'person_id' => User::factory(),
            'role' => Role::Member,
        ];
    }
}
