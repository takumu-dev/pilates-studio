<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Schedule\Models;

use App\Modules\Schedule\Models\ClassType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassType>
 */
final class ClassTypeFactory extends Factory
{
    #[\Override]
    protected $model = ClassType::class;

    /**
     * @return array<model-property<ClassType>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->numerify('Reformer ####'),
            'minutes' => 50,
        ];
    }
}
