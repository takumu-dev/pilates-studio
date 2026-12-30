<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Places\Queries\ListRoomIds;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Seeder;

final class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $this->callOnce(PlacesSeeder::class);

        $location = resolve(ListLocations::class)->get()[0];
        $roomId = resolve(ListRoomIds::class)->get($location->id)[0];
        $ayu = User::factory()->createOne(['name' => 'Ayu Lestari', 'email' => 'ayu@example.com']);
        $bagas = User::factory()->createOne(['name' => 'Bagas Pratama', 'email' => 'bagas@example.com']);
        $basic = ClassTypeFactory::new()->createOne(['name' => 'Reformer Basic']);
        $flow = ClassTypeFactory::new()->createOne(['name' => 'Reformer Flow']);

        foreach (range(1, 3) as $day) {
            foreach ([[8, 0, $basic, $ayu], [9, 15, $flow, $ayu], [17, 0, $basic, $bagas]] as [$hour, $minute, $classType, $instructor]) {
                SessionFactory::new()->createOne([
                    'room_id' => $roomId,
                    'class_type_id' => $classType->id,
                    'instructor_id' => $instructor->id,
                    'starts_at' => now($location->timeZone)->addDays($day)->setTime($hour, $minute)->utc(),
                ]);
            }
        }
    }
}
