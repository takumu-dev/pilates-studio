<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Places\Models;

use App\Modules\Places\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
final class RoomFactory extends Factory
{
    #[\Override]
    protected $model = Room::class;

    /**
     * @return array<model-property<Room>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'location_id' => LocationFactory::new(),
            'name' => 'Ruang '.fake()->unique()->numberBetween(1, 999),
            'rows' => 2,
            'columns' => 3,
        ];
    }
}
