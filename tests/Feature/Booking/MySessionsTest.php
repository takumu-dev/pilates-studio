<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

// The instructor sees the own sessions of all locations.

beforeEach(function () {
    // 10.00 on 15 January in Jakarta, and 12.00 in Jayapura.
    $this->travelTo('2027-01-15 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->sentani = LocationFactory::new()->createOne(['name' => 'Sentani', 'time_zone' => 'Asia/Jayapura'])->id;
    $this->ayu = User::factory()->withRoles(Role::Instructor, $this->kemang, $this->sentani)->createOne();
    $this->actingAs($this->ayu);
});

/**
 * @param  array<string, mixed>  $session
 */
function ownSession(string $startsAt, ?int $locationId = null, array $session = []): int
{
    return SessionFactory::new()->createOne([
        'room_id' => RoomFactory::new()->createOne(['location_id' => $locationId ?? test()->kemang, 'name' => 'Ruang Reformer'])->id,
        'instructor_id' => test()->ayu->id,
        'starts_at' => $startsAt,
        ...$session,
    ])->id;
}

/**
 * @return list<int>
 */
function sessionsOnPage(string $query = ''): array
{
    return array_map(
        fn (array $own): int => $own['session']['id'],
        test()->get("/my-sessions{$query}")->assertOk()->inertiaProps('sessions'),
    );
}

test('an instructor sees only the own sessions, with the place and the number of taken spots', function () {
    $session = ownSession('2027-01-16 01:00:00');
    $room = RoomFactory::new()->createOne(['location_id' => $this->kemang, 'name' => 'Ruang Matras'])->id;
    SessionFactory::new()->createOne([
        'room_id' => $room,
        'instructor_id' => User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne()->id,
        'starts_at' => '2027-01-16 01:00:00',
    ]);
    $own = ownSession('2027-01-17 01:00:00', session: ['room_id' => $room]);
    $spots = array_map(
        fn (int $column) => SpotFactory::new()->createOne(['room_id' => $room, 'column' => $column, 'label' => "R{$column}"]),
        [1, 2, 3],
    );
    BookingFactory::new()->createOne(['session_id' => $own, 'spot_id' => $spots[0]->id]);

    $this->get('/my-sessions')->assertInertia(fn (Page $page) => $page
        ->component('booking/MySessions')
        ->where('isOld', false)
        ->where('nextPage', null)
        ->has('sessions', 2)
        ->where('sessions.0.session.id', $session)
        ->where('sessions.1.session.id', $own)
        ->where('sessions.1.location.name', 'Kemang')
        ->where('sessions.1.location.timeZone', 'Asia/Jakarta')
        ->where('sessions.1.roomName', 'Ruang Matras')
        ->where('sessions.1.spots', 3)
        ->where('sessions.1.taken', 1));
});

test('the list starts with the full day of today at each location, and the older sessions are one step away', function () {
    $longAgo = ownSession('2026-06-01 01:00:00');
    // The day starts at 17.00 UTC in Jakarta and at 15.00 UTC in Jayapura.
    $yesterday = ownSession('2027-01-14 16:10:00');
    $sentaniYesterday = ownSession('2027-01-14 14:10:00', $this->sentani);
    $sentaniToday = ownSession('2027-01-14 15:00:00', $this->sentani);
    $today = ownSession('2027-01-14 17:00:00');
    $tomorrow = ownSession('2027-01-15 17:00:00');

    expect(sessionsOnPage())->toBe([$sentaniToday, $today, $tomorrow])
        ->and(sessionsOnPage('?show=old'))->toBe([$yesterday, $sentaniYesterday, $longAgo]);
});

test('a session over midnight stays in the list on the next day', function () {
    $this->travelTo('2027-01-14 17:10:00');
    $session = ownSession('2027-01-14 16:30:00');

    expect(sessionsOnPage())->toBe([$session])
        ->and(sessionsOnPage('?show=old'))->toBe([]);
});

test('a cancelled session stays in the list with its state', function () {
    ownSession('2027-01-16 01:00:00', session: ['cancelled_at' => now()]);

    expect($this->get('/my-sessions')->inertiaProps('sessions.0.session.isCancelled'))->toBeTrue();
});

test('a page has 20 sessions', function () {
    $sessions = array_map(fn (int $day): int => ownSession("2027-02-{$day} 01:00:00"), range(1, 21));

    expect(sessionsOnPage())->toBe(array_slice($sessions, 0, 20))
        ->and($this->get('/my-sessions')->inertiaProps('nextPage'))->toBe(2)
        ->and(sessionsOnPage('?page=2'))->toBe([$sessions[20]])
        ->and($this->get('/my-sessions?page=2')->inertiaProps('nextPage'))->toBeNull()
        ->and(sessionsOnPage('?page=9'))->toBe([]);
    $this->get('/my-sessions?page=x')->assertSessionHasErrors('page');
});

test('an instructor cannot open the session of a different instructor', function () {
    $other = SessionFactory::new()->createOne()->id;

    $this->get("/my-sessions/{$other}")->assertNotFound();
    $this->get('/my-sessions/999999')->assertNotFound();
});
