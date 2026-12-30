<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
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
        ->assertSeeIn('section:nth-of-type(1)', 'Jumat, 01 Januari 2027')
        ->assertSeeIn('section:nth-of-type(1)', '23.59')
        ->assertSeeIn('section:nth-of-type(2)', 'Sabtu, 02 Januari 2027')
        ->assertSeeIn('section:nth-of-type(2)', '00.00');
})->with([
    'Jakarta' => ['Asia/Jakarta', '2027-01-01 16:59:00', '2027-01-01 17:00:00'],
    'Jayapura' => ['Asia/Jayapura', '2027-01-01 14:59:00', '2027-01-01 15:00:00'],
]);

test('only a member can open a session to book it', function (Role $role, int $links) {
    $session = SessionFactory::new()->createOne();
    $this->actingAs(User::factory()->withRoles($role, LocationFactory::new()->createOne()->id)->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertScript('document.querySelectorAll("section li").length', 1)
        ->assertScript("document.querySelectorAll('a[href$=\"/sessions/{$session->id}/book\"]').length", $links);
})->with([[Role::Member, 1], [Role::Instructor, 0], [Role::FrontDesk, 0]]);
