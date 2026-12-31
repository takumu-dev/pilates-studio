<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    // Wednesday, 10.00 in Jakarta.
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'time_zone' => 'Asia/Jakarta'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang])->id;
    $this->actingAs(User::factory()->createOne());
});

/**
 * @param  array<string, mixed>  $values
 */
function sessionAt(int $room, string $startsAt, array $values = []): int
{
    return SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => $startsAt, ...$values])->id;
}

/**
 * @return list<int> the numbers of the sessions on the page
 */
function sessionsOn(string $address): array
{
    return array_column(array_column(test()->get($address)->assertOk()->inertiaProps('sessions'), 'session'), 'id');
}

test('only a signed-in user sees the schedule', function () {
    auth()->logout();

    $this->get(route('schedule'))->assertRedirect(route('login'));
});

test('a member sees the sessions of one day at one location, the first one first', function () {
    $basic = ClassTypeFactory::new()->createOne(['name' => 'Reformer Basic'])->id;
    $ayu = User::factory()->createOne(['name' => 'Ayu Lestari'])->id;
    SpotFactory::new()->createOne(['room_id' => $this->room, 'label' => 'R1', 'column' => 1]);
    $taken = SpotFactory::new()->createOne(['room_id' => $this->room, 'label' => 'R2', 'column' => 2])->id;
    $free = SpotFactory::new()->createOne(['room_id' => $this->room, 'label' => 'R3', 'column' => 3])->id;

    // The day starts at 17.00 UTC in Jakarta.
    sessionAt($this->room, '2027-01-01 16:09:59');
    $last = sessionAt($this->room, '2027-01-02 16:59:59');
    $first = sessionAt($this->room, '2027-01-01 17:00:00', ['class_type_id' => $basic, 'instructor_id' => $ayu]);
    sessionAt($this->room, '2027-01-02 17:50:00');
    sessionAt(RoomFactory::new()->createOne()->id, '2027-01-02 03:00:00');
    BookingFactory::new()->createOne(['session_id' => $first, 'spot_id' => $taken]);
    BookingFactory::new()->createOne(['session_id' => $first, 'spot_id' => $free, 'state' => BookingState::CancelledInTime]);

    $this->get("/schedule?location={$this->kemang}&day=2027-01-02")->assertInertia(fn (Page $page) => $page
        ->component('schedule/Schedule')
        ->where('locationId', $this->kemang)
        ->where('locations.0.name', 'Kemang')
        ->where('locations.0.timeZone', 'Asia/Jakarta')
        ->where('day', '2027-01-02')
        ->has('sessions', 2)
        ->where('sessions.0.session.id', $first)
        ->where('sessions.0.session.classType', 'Reformer Basic')
        ->where('sessions.0.session.classTypeId', $basic)
        ->where('sessions.0.session.instructor', 'Ayu Lestari')
        ->where('sessions.0.session.instructorId', $ayu)
        ->where('sessions.0.session.startsAt', '2027-01-01T17:00:00.000000Z')
        ->where('sessions.0.session.endsAt', '2027-01-01T17:50:00.000000Z')
        ->where('sessions.0.spots', 3)
        ->where('sessions.0.taken', 1)
        ->where('sessions.1.session.id', $last)
        ->where('sessions.1.taken', 0));
});

test('the schedule opens today, and a member can choose the next 30 days', function (string $day, string $shown) {
    $this->get("/schedule?day={$day}")->assertInertia(fn (Page $page) => $page
        ->has('days', 31)
        ->where('days.0', '2026-12-30')
        ->where('days.30', '2027-01-29')
        ->where('day', $shown));
})->with([
    'no day' => ['', '2026-12-30'],
    'the last day' => ['2027-01-29', '2027-01-29'],
    'after the last day' => ['2027-01-30', '2026-12-30'],
    'yesterday' => ['2026-12-29', '2026-12-30'],
    'not a day' => ['2027-02-31', '2026-12-30'],
]);

test('today is the day at the location', function () {
    $jayapura = LocationFactory::new()->createOne(['time_zone' => 'Asia/Jayapura'])->id;
    $this->travelTo('2026-12-30 15:30:00');

    $this->get("/schedule?location={$this->kemang}")->assertInertia(fn (Page $page) => $page->where('day', '2026-12-30'));
    $this->get("/schedule?location={$jayapura}")->assertInertia(fn (Page $page) => $page->where('day', '2026-12-31'));
});

test('the schedule shows which sessions are cancelled, started or ended', function () {
    sessionAt($this->room, '2026-12-30 01:00:00');
    sessionAt($this->room, '2026-12-30 02:30:00');
    sessionAt($this->room, '2026-12-30 05:00:00', ['cancelled_at' => now()]);

    $sessions = $this->get('/schedule')->inertiaProps('sessions');

    expect(array_map(fn (array $row): array => [$row['hasStarted'], $row['hasEnded'], $row['session']['isCancelled']], $sessions))
        ->toBe([[true, true, false], [true, false, false], [false, false, true]]);
});

test('an instructor first sees the own location', function () {
    $dago = LocationFactory::new()->createOne()->id;
    $this->actingAs(User::factory()->withRoles(Role::Instructor, $dago)->createOne());

    $this->get('/schedule')->assertInertia(fn (Page $page) => $page->where('locationId', $dago)->has('locations', 2));
});

test('a member first sees the home location', function () {
    $dago = LocationFactory::new()->createOne()->id;
    $this->actingAs(User::factory()->createOne(['home_location_id' => $dago]));

    $this->get('/schedule')->assertInertia(fn (Page $page) => $page->where('locationId', $dago)->has('locations', 2));
});

test('staff see the full week of the day, from Monday to Sunday', function () {
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());
    sessionAt($this->room, '2026-12-27 16:09:59');
    $first = sessionAt($this->room, '2026-12-27 17:00:00');
    $last = sessionAt($this->room, '2027-01-03 16:59:59');
    sessionAt($this->room, '2027-01-03 17:50:00');

    foreach (['', '?day=2026-12-28', '?day=2027-01-03'] as $query) {
        expect(sessionsOn("/schedule{$query}"))->toBe([$first, $last]);
    }

    $this->get('/schedule')->assertInertia(fn (Page $page) => $page
        ->component('schedule/Week')
        ->where('days.0', '2026-12-28')
        ->where('days.6', '2027-01-03')
        ->where('day', '2026-12-30')
        ->where('today', '2026-12-30'));
});

test('staff see only the weeks of their own locations', function () {
    $dago = LocationFactory::new()->createOne()->id;

    $this->actingAs(User::factory()->withRoles(Role::Manager, $dago)->withTwoFactor()->createOne());
    $this->get("/schedule?location={$this->kemang}")
        ->assertInertia(fn (Page $page) => $page->has('locations', 1)->where('locationId', $dago));

    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());
    $this->get("/schedule?location={$dago}")
        ->assertInertia(fn (Page $page) => $page->has('locations', 2)->where('locationId', $dago));
});

test('the page knows in which sessions the member has a spot', function () {
    $member = User::factory()->createOne();
    $spot = SpotFactory::new()->createOne(['room_id' => $this->room])->id;
    $own = sessionAt($this->room, '2026-12-30 05:00:00');
    $cancelled = sessionAt($this->room, '2026-12-30 06:00:00');
    $different = sessionAt($this->room, '2026-12-30 07:00:00');
    BookingFactory::new()->createOne(['session_id' => $own, 'spot_id' => $spot, 'member_id' => $member->id]);
    BookingFactory::new()->createOne(['session_id' => $cancelled, 'spot_id' => $spot, 'member_id' => $member->id, 'state' => BookingState::CancelledInTime]);
    BookingFactory::new()->createOne(['session_id' => $different, 'spot_id' => $spot]);

    expect($this->actingAs($member)->get('/schedule')->inertiaProps('bookedSessionIds'))->toBe([$own]);
});

test('a wrong address opens a page and no error', function (string $address) {
    $this->get($address)->assertOk();
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());
    $this->get($address)->assertOk();
})->with([
    '/schedule?day[]=1', '/schedule?day=2027-02-30', '/schedule?day=9999-12-31', '/schedule?day=0000-01-01',
    '/schedule?location[]=1', '/schedule?location=99999999999999999999',
]);
