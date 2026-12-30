<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Schedule\Models;

use App\Models\User;
use App\Modules\Schedule\Models\Session;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Session>
 */
final class SessionFactory extends Factory
{
    #[\Override]
    protected $model = Session::class;

    /**
     * @return array<model-property<Session>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'room_id' => RoomFactory::new(),
            'instructor_id' => User::factory(),
            'class_type_id' => ClassTypeFactory::new(),
            'starts_at' => now()->addDay(),
            'ends_at' => fn (array $session) => CarbonImmutable::make($session['starts_at'])?->addMinutes(50),
        ];
    }
}
