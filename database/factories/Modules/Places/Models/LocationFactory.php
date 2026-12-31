<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Places\Models;

use App\Modules\Places\Data\TimeZone;
use App\Modules\Places\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
final class LocationFactory extends Factory
{
    #[\Override]
    protected $model = Location::class;

    /**
     * @return array<model-property<Location>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'name' => fake()->city(),
            'address' => fake()->streetAddress(),
            'time_zone' => TimeZone::Western,
            'tax_name' => 'PBJT',
            'tax_rate_percent' => 10,
            'invoice_code' => Str::upper(fake()->unique()->lexify('????')),
        ];
    }
}
