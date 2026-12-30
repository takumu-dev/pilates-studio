<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Places\Models;

use App\Modules\Places\Data\SpotKind;
use App\Modules\Places\Models\Spot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Spot>
 */
final class SpotFactory extends Factory
{
    #[\Override]
    protected $model = Spot::class;

    /**
     * @return array<model-property<Spot>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'room_id' => RoomFactory::new(),
            'kind' => SpotKind::Reformer,
            'label' => 'R1',
            'row' => 1,
            'column' => 1,
        ];
    }
}
