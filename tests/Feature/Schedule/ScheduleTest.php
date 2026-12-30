<?php

declare(strict_types=1);

use App\Models\User;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->actingAs(User::factory()->create());
});

test('only a signed-in user with a confirmed email address sees the schedule', function () {
    $this->actingAs(User::factory()->unverified()->create());
    $this->get(route('schedule'))->assertRedirect(route('verification.notice'));

    auth()->logout();
    $this->get(route('schedule'))->assertRedirect(route('login'));
});

test('the schedule shows the sessions of the next seven days, the first one first', function () {
    $location = LocationFactory::new()->create(['name' => 'Kemang', 'time_zone' => 'Asia/Jakarta']);
    $room = RoomFactory::new()->create(['location_id' => $location->id]);
    $basic = ClassTypeFactory::new()->create(['name' => 'Reformer Basic']);
    $ayu = User::factory()->create(['name' => 'Ayu Lestari']);
    $session = fn (string $startsAt): int => SessionFactory::new()->create([
        'room_id' => $room->id,
        'class_type_id' => $basic->id,
        'instructor_id' => $ayu->id,
        'starts_at' => $startsAt,
    ])->id;

    $session('2026-12-30 03:00:00');
    $second = $session('2027-01-06 02:59:59');
    $first = $session('2026-12-30 03:00:01');
    $session('2027-01-06 03:00:01');

    $this->get(route('schedule'))->assertInertia(fn (Page $page) => $page
        ->component('schedule/Schedule')
        ->where('location.name', 'Kemang')
        ->where('location.timeZone', 'Asia/Jakarta')
        ->has('sessions', 2)
        ->where('sessions.0.id', $first)
        ->where('sessions.0.classType', 'Reformer Basic')
        ->where('sessions.0.instructor', 'Ayu Lestari')
        ->where('sessions.0.startsAt', '2026-12-30T03:00:01.000000Z')
        ->where('sessions.0.endsAt', '2026-12-30T03:50:01.000000Z')
        ->where('sessions.1.id', $second));
});

test('the schedule has only the sessions of its own location', function () {
    LocationFactory::new()->create(['name' => 'Kemang']);
    SessionFactory::new()->create();

    $this->get(route('schedule'))->assertInertia(fn (Page $page) => $page
        ->where('location.name', 'Kemang')
        ->where('sessions', []));
});

test('the schedule opens when there is no location', function () {
    $this->get(route('schedule'))->assertInertia(fn (Page $page) => $page
        ->where('location', null)
        ->where('sessions', []));
});
