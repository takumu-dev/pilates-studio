<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'time_zone' => 'Asia/Jakarta'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago', 'time_zone' => 'Asia/Jayapura'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang, 'name' => 'Ruang Reformer'])->id;
    $this->dagoRoom = RoomFactory::new()->createOne(['location_id' => $this->dago, 'name' => 'Ruang Matras'])->id;
    $this->flow = ClassTypeFactory::new()->createOne(['name' => 'Reformer Flow'])->id;
    $this->ayu = User::factory()->withRoles(Role::Instructor, $this->kemang, $this->dago)->createOne(['name' => 'Ayu Lestari'])->id;
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function classForm(array $changes = []): array
{
    return [
        'class_type' => test()->flow,
        'instructor' => test()->ayu,
        'room' => test()->room,
        'day' => '2027-01-05',
        'start' => '18:30',
        'minutes' => 50,
        'repeat_until' => null,
        ...$changes,
    ];
}

/**
 * @return list<string> the starts of the sessions that a member sees on these days
 */
function startsOn(int $location, string ...$days): array
{
    $member = User::factory()->createOne();
    $starts = [];

    foreach ($days as $day) {
        $sessions = test()->actingAs($member)->get("/schedule?location={$location}&day={$day}")->inertiaProps('sessions');
        $starts = [...$starts, ...array_column(array_column($sessions, 'session'), 'startsAt')];
    }

    return $starts;
}

/**
 * @return list<array{string, string, string}> the start, the kind and the location of each overlap
 */
function overlaps(): array
{
    return array_map(
        fn ($overlap): array => [$overlap->time->startsAt->toDateTimeString(), $overlap->kind->value, $overlap->otherLocation],
        session()->get(SessionKey::FLASH_DATA)['overlaps'],
    );
}

test('staff make a class, and a member sees it with its own length', function () {
    $this->post('/sessions', classForm(['minutes' => 75]))
        ->assertRedirect("/schedule?location={$this->kemang}&day=2027-01-05")
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 sesi disimpan.']);

    $this->actingAs(User::factory()->createOne())->get("/schedule?location={$this->kemang}&day=2027-01-05")
        ->assertInertia(fn (Page $page) => $page
            ->has('sessions', 1)
            ->where('sessions.0.session.classType', 'Reformer Flow')
            ->where('sessions.0.session.instructor', 'Ayu Lestari')
            ->where('sessions.0.session.startsAt', '2027-01-05T11:30:00.000000Z')
            ->where('sessions.0.session.endsAt', '2027-01-05T12:45:00.000000Z'));
});

test('the start is on the clock at the location', function () {
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne())
        ->post('/sessions', classForm(['room' => $this->dagoRoom, 'start' => '00:00']));

    expect(startsOn($this->dago, '2027-01-04', '2027-01-05'))->toBe(['2027-01-04T15:00:00.000000Z']);
});

test('the form has the own locations, their rooms, their instructors and the usual lengths', function () {
    User::factory()->withRoles(Role::Instructor, $this->dago)->createOne();
    User::factory()->withRoles(Role::Manager, $this->kemang)->createOne();
    $owner = User::factory()->withRoles([Role::Owner, Role::Instructor])->createOne(['name' => 'Zahra']);

    $this->get('/sessions/new?day=2027-01-05')->assertInertia(fn (Page $page) => $page
        ->component('schedule/NewClass')
        ->where('classTypes', [['id' => $this->flow, 'name' => 'Reformer Flow', 'minutes' => 50]])
        ->has('locations', 1)
        ->where('locationId', $this->kemang)
        ->where('locations.0.today', '2026-12-30')
        ->where('locations.0.rooms.0.id', $this->room)
        ->where('locations.0.instructors', [
            ['id' => $this->ayu, 'name' => 'Ayu Lestari'],
            ['id' => $owner->id, 'name' => 'Zahra'],
        ])
        ->where('day', '2027-01-05'));
});

test('a repeat makes one session for each week, also on the last day', function () {
    $this->post('/sessions', classForm(['repeat_until' => '2027-01-19']))
        ->assertInertiaFlash('toast.message', '3 sesi disimpan.');

    expect(startsOn($this->kemang, '2027-01-05', '2027-01-12', '2027-01-19', '2027-01-26'))->toBe([
        '2027-01-05T11:30:00.000000Z', '2027-01-12T11:30:00.000000Z', '2027-01-19T11:30:00.000000Z',
    ]);
});

test('each session of a repeat is its own session', function () {
    $this->post('/sessions', classForm(['repeat_until' => '2027-01-19']));
    $second = $this->get('/schedule?day=2027-01-12')->inertiaProps('sessions.0.session.id');
    $this->post("/sessions/{$second}/cancel", ['version' => 1]);

    foreach (['2027-01-05' => false, '2027-01-12' => true, '2027-01-19' => false] as $day => $isCancelled) {
        expect($this->get("/schedule?day={$day}")->inertiaProps('sessions.0.session.isCancelled'))->toBe($isCancelled);
    }
});

test('a class can repeat for one year', function (string $until, string $message) {
    $this->post('/sessions', classForm(['repeat_until' => $until]))->assertInertiaFlash('toast.message', $message);
})->with([
    'one year' => ['2028-01-05', '53 sesi disimpan.'],
    'more than one year' => ['2028-01-07', 'Kelas bisa diulang paling lama satu tahun.'],
]);

test('one overlap in a repeat saves nothing, and the page shows all overlaps', function () {
    $matFlow = ClassTypeFactory::new()->createOne(['name' => 'Mat Flow'])->id;
    // Ayu teaches in Dago, and a different instructor has the room in Kemang.
    SessionFactory::new()->createOne([
        'room_id' => $this->dagoRoom, 'instructor_id' => $this->ayu, 'class_type_id' => $matFlow,
        'starts_at' => '2027-01-12 11:00:00',
    ]);
    SessionFactory::new()->createOne(['room_id' => $this->room, 'starts_at' => '2027-01-26 12:19:59']);

    $this->from('/sessions/new')->post('/sessions', classForm(['repeat_until' => '2027-02-02']))
        ->assertRedirect('/sessions/new');

    expect(overlaps())->toBe([
        ['2027-01-12 11:30:00', 'instructor', 'Dago'],
        ['2027-01-26 11:30:00', 'room', 'Kemang'],
    ])->and(startsOn($this->kemang, '2027-01-05', '2027-01-12', '2027-01-19'))->toBe([]);
});

test('a session that overlaps with the instructor and with the room shows both', function () {
    SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-05 11:30:00',
    ]);

    $this->post('/sessions', classForm());

    expect(array_column(overlaps(), 1))->toBe(['instructor', 'room']);
});

test('the time directly before and after a different session is free', function (string $start) {
    SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-05 11:30:00',
    ]);

    $this->post('/sessions', classForm(['start' => $start]))->assertInertiaFlash('toast.message', '1 sesi disimpan.');
})->with(['17:40', '19:20']);

test('a cancelled session does not block the room or the instructor', function () {
    SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-05 11:30:00', 'cancelled_at' => now(),
    ]);

    $this->post('/sessions', classForm())->assertInertiaFlash('toast.message', '1 sesi disimpan.');
});

test('staff cannot make a class that is not possible', function (Closure $changes, string $message) {
    $this->post('/sessions', classForm($changes->call($this)))->assertInertiaFlash('toast.message', $message);

    expect(startsOn($this->kemang, '2026-12-30', '2027-01-05'))->toBe([]);
})->with([
    'in the past' => [
        fn () => ['day' => '2026-12-30', 'start' => '09:59'],
        'Waktu mulai sudah lewat. Pilih waktu lain.',
    ],
    'at a different location' => [
        fn () => ['room' => $this->dagoRoom],
        'Anda hanya bisa mengatur sesi di lokasi Anda.',
    ],
    'with a person who is not an instructor' => [
        fn () => ['instructor' => User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne()->id],
        'Orang ini bukan instruktur di lokasi ini.',
    ],
    'with an instructor of a different location' => [
        fn () => ['instructor' => User::factory()->withRoles(Role::Instructor, $this->dago)->createOne()->id],
        'Orang ini bukan instruktur di lokasi ini.',
    ],
]);

test('a class must have correct values', function (string $field, mixed $wrong) {
    $this->post('/sessions', classForm([$field => $wrong]))->assertSessionHasErrors($field);
})->with([
    ['class_type', null], ['class_type', 0], ['instructor', null], ['room', null],
    ['day', '2027-02-31'], ['start', '24:00'], ['start', '6.30'],
    ['minutes', 9], ['minutes', 241], ['minutes', '50.5'], ['repeat_until', '2027-01-04'],
]);
