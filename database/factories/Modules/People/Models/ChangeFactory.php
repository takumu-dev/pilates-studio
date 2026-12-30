<?php

declare(strict_types=1);

namespace Database\Factories\Modules\People\Models;

use App\Models\User;
use App\Modules\People\Data\ChangeKind;
use App\Modules\People\Models\Change;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Change>
 */
final class ChangeFactory extends Factory
{
    #[\Override]
    protected $model = Change::class;

    /**
     * @return array<model-property<Change>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'kind' => ChangeKind::Roles,
            'person_id' => User::factory(),
            'old_value' => ['roles' => [], 'locationIds' => []],
            'new_value' => ['roles' => ['owner'], 'locationIds' => []],
        ];
    }
}
