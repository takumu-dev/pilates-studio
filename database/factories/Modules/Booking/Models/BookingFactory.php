<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Booking\Models;

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
final class BookingFactory extends Factory
{
    #[\Override]
    protected $model = Booking::class;

    /**
     * @return array<model-property<Booking>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'session_id' => SessionFactory::new(),
            'spot_id' => SpotFactory::new(),
            'member_id' => User::factory(),
            'state' => BookingState::Booked,
        ];
    }
}
