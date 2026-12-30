<?php

declare(strict_types=1);

use App\Models\User;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;

test('each session is below its day at the location', function (string $timeZone, string $beforeMidnight, string $midnight) {
    $this->travelTo('2026-12-30 03:00:00');
    $room = RoomFactory::new()->createOne([
        'location_id' => LocationFactory::new()->createOne(['time_zone' => $timeZone])->id,
    ]);
    SessionFactory::new()->create(['room_id' => $room->id, 'starts_at' => $beforeMidnight]);
    SessionFactory::new()->create(['room_id' => $room->id, 'starts_at' => $midnight]);
    $this->actingAs(User::factory()->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertSeeIn('section:nth-of-type(1)', 'Friday, January 1, 2027')
        ->assertSeeIn('section:nth-of-type(1)', '23:59')
        ->assertSeeIn('section:nth-of-type(2)', 'Saturday, January 2, 2027')
        ->assertSeeIn('section:nth-of-type(2)', '00:00');
})->with([
    'Jakarta' => ['Asia/Jakarta', '2027-01-01 16:59:00', '2027-01-01 17:00:00'],
    'Jayapura' => ['Asia/Jayapura', '2027-01-01 14:59:00', '2027-01-01 15:00:00'],
]);
