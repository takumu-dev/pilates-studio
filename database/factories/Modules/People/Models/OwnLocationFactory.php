<?php

declare(strict_types=1);

namespace Database\Factories\Modules\People\Models;

use App\Models\User;
use App\Modules\People\Models\OwnLocation;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OwnLocation>
 */
final class OwnLocationFactory extends Factory
{
    #[\Override]
    protected $model = OwnLocation::class;

    /**
     * @return array<model-property<OwnLocation>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'person_id' => User::factory(),
            'location_id' => LocationFactory::new(),
        ];
    }
}
