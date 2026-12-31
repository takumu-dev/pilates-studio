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
    private const array EACH_DAY = [1, 2, 3, 4, 5, 6, 7];

    /**
     * Five weeks, from the Monday of this week.
     */
    public function run(): void
    {
        $this->callOnce([PlacesSeeder::class, PeopleSeeder::class]);

        [$kemang, $dago] = resolve(ListLocations::class)->get();
        [$reformers, $mats] = resolve(ListRoomIds::class)->get($kemang->id);
        [$dagoRoom] = resolve(ListRoomIds::class)->get($dago->id);
        $instructor = fn (string $name): int => User::query()->where('email', "{$name}@example.com")->sole()->id;
        [$ayu, $bagas, $citra] = [$instructor('ayu'), $instructor('bagas'), $instructor('citra')];
        $type = fn (string $name): int => ClassTypeFactory::new()->createOne(['name' => $name])->id;
        [$basic, $flow] = [$type('Reformer Basic'), $type('Reformer Flow')];
        [$jumpboard, $matFlow] = [$type('Reformer Jumpboard'), $type('Mat Flow')];
        $monday = now($kemang->timeZone)->startOfWeek();

        foreach ([
            [self::EACH_DAY, '08:00', $basic, $ayu, $reformers],
            [self::EACH_DAY, '09:15', $flow, $ayu, $reformers],
            [[1, 3, 5], '12:00', $matFlow, $citra, $mats],
            [[6], '16:00', $jumpboard, $bagas, $reformers],
            [self::EACH_DAY, '17:00', $basic, $bagas, $reformers],
            [[4], '18:30', $flow, $bagas, $reformers],
            [[2], '18:00', $matFlow, $ayu, $dagoRoom],
            [[2, 4, 6], '09:00', $basic, $citra, $dagoRoom],
        ] as [$weekdays, $clock, $classType, $instructorId, $room]) {
            foreach (range(0, 4) as $week) {
                foreach ($weekdays as $weekday) {
                    SessionFactory::new()->createOne([
                        'room_id' => $room,
                        'class_type_id' => $classType,
                        'instructor_id' => $instructorId,
                        'starts_at' => $monday->addDays($week * 7 + $weekday - 1)->setTimeFromTimeString($clock)->utc(),
                        // The studio cancelled the jumpboard classes of the first two weeks.
                        'cancelled_at' => $classType === $jumpboard && $week < 2 ? now() : null,
                    ]);
                }
            }
        }
    }
}
