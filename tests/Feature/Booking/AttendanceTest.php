<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;

// Ayu gives a class at 08.00 in Jakarta, which is 01.00 in UTC. Sari has the spot R3 in it.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang])->id;
    $this->ayu = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne();
    $this->session = SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu->id, 'starts_at' => '2027-01-15 01:00:00',
    ])->id;
    $this->sari = User::factory()->createOne(['name' => 'Sari Utami']);
    addCredits($this->sari, 3);
    $this->actingAs($this->sari)
        ->post("/sessions/{$this->session}/bookings", bookingForm(spotAt(1, 3, 'R3')));
    $this->booking = $this->get('/bookings')->inertiaProps('bookings.0.id');
});

function spotAt(int $row, int $column, string $label): int
{
    return SpotFactory::new()->createOne([
        'room_id' => test()->room, 'row' => $row, 'column' => $column, 'label' => $label,
    ])->id;
}

function recordAttendance(User $user, bool $attended): TestResponse
{
    return test()->actingAs($user)->put('/bookings/'.test()->booking.'/attendance', ['attended' => $attended]);
}

function stateOnInstructorPage(): string
{
    return test()->actingAs(test()->ayu)->get('/my-sessions/'.test()->session)->inertiaProps('bookings.0.state');
}

/**
 * @return array<string, mixed> the only old booking of Sari
 */
function oldBookingOfSari(): array
{
    $bookings = test()->actingAs(test()->sari)->get('/bookings?show=old')->inertiaProps('bookings');
    expect($bookings)->toHaveCount(1);

    return $bookings[0];
}

test('from the start of a session, its instructor records who came and can correct it', function () {
    $this->travelTo('2027-01-15 00:59:59');
    $this->actingAs($this->ayu)->get("/my-sessions/{$this->session}")->assertInertia(fn (Page $page) => $page->where('hasStarted', false));
    recordAttendance($this->ayu, true)->assertInertiaFlash('toast.message', 'Absensi baru bisa dicatat setelah sesi mulai.');
    expect(stateOnInstructorPage())->toBe('booked');

    $this->travelTo('2027-01-15 01:00:00');
    $this->get("/my-sessions/{$this->session}")->assertInertia(fn (Page $page) => $page->where('hasStarted', true));
    recordAttendance($this->ayu, true)->assertInertiaFlashMissing('toast');
    expect(stateOnInstructorPage())->toBe('attended');

    recordAttendance($this->ayu, false);
    expect(stateOnInstructorPage())->toBe('no_show');

    // There is no last day for a correction.
    $this->travelTo('2027-03-15 01:00:00');
    recordAttendance($this->ayu, true);
    expect(stateOnInstructorPage())->toBe('attended');
});

test('attendance has no effect on the credits, and the member sees the record', function () {
    $credits = fn (): int => $this->actingAs($this->sari)->get("/sessions/{$this->session}/book")->inertiaProps('terms.credits.left');
    $this->travelTo('2027-01-15 03:00:00');

    // Nobody recorded it.
    expect(oldBookingOfSari())->toMatchArray(['state' => 'booked', 'isNext' => false])
        ->and($credits())->toBe(2);

    recordAttendance($this->ayu, false);
    expect(oldBookingOfSari())->toMatchArray(['state' => 'no_show', 'canCancel' => false])
        ->and($credits())->toBe(2);

    recordAttendance($this->ayu, true);
    expect(oldBookingOfSari())->toMatchArray(['state' => 'attended', 'canCancel' => false])
        ->and($credits())->toBe(2);

    $this->actingAs($this->sari)->post("/bookings/{$this->booking}/cancel", ['expects_credit' => false])
        ->assertInertiaFlash('toast.type', 'error');
    expect(stateOnInstructorPage())->toBe('attended')->and($credits())->toBe(2);
});

test('the staff of the location records the attendance', function (Role $role) {
    $staff = User::factory()->withRoles($role, $this->kemang)->withTwoFactor()->createOne();
    $this->travelTo('2027-01-15 01:10:00');

    recordAttendance($staff, false);

    $this->get("/sessions/{$this->session}")->assertInertia(fn (Page $page) => $page
        ->component('schedule/Session')
        ->where('hasStarted', true)
        ->has('bookings', 1)
        ->where('bookings.0.memberName', 'Sari Utami')
        ->where('bookings.0.state', 'no_show'));
})->with([Role::Owner, Role::Manager, Role::FrontDesk]);

test('a different instructor and the staff of a different location cannot see or record the attendance', function (Closure $person) {
    $this->travelTo('2027-01-15 01:10:00');
    $user = $person();

    foreach (["/my-sessions/{$this->session}", "/sessions/{$this->session}"] as $path) {
        expect($this->actingAs($user)->get($path)->getStatusCode())->toBeIn([403, 404]);
    }

    recordAttendance($user, true)->assertInertiaFlash('toast.message', 'Anda hanya bisa mencatat absensi sesi Anda atau lokasi Anda.');
    expect(stateOnInstructorPage())->toBe('booked');
})->with([
    'an instructor of the same location' => [fn () => User::factory()->withRoles(Role::Instructor, test()->kemang)->createOne()],
    'the front desk of a different location' => [fn () => User::factory()->withRoles(Role::FrontDesk, test()->dago)->createOne()],
    'a manager of a different location' => [fn () => User::factory()->withRoles(Role::Manager, test()->dago)->withTwoFactor()->createOne()],
    'front desk at one location, and instructor there' => [
        fn () => User::factory()->withRoles([Role::FrontDesk, Role::Instructor], test()->dago)->createOne(),
    ],
]);

test('a person who is not an instructor now cannot open the old sessions', function () {
    $this->travelTo('2027-01-15 01:10:00');
    $former = User::factory()->withRoles(Role::FrontDesk, $this->dago)->createOne();
    $session = SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $former->id, 'starts_at' => '2027-01-14 01:00:00',
    ])->id;
    $this->booking = BookingFactory::new()->createOne(['session_id' => $session])->id;

    $this->actingAs($former)->get("/my-sessions/{$session}")->assertForbidden();
    recordAttendance($former, true)->assertInertiaFlash('toast.type', 'error');
});

test('an instructor who also is a member or works at the front desk sees the own sessions', function (array $roles) {
    $this->travelTo('2027-01-15 01:10:00');
    $citra = User::factory()->withRoles($roles, $this->dago)->createOne();
    $session = SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $citra->id, 'starts_at' => '2027-01-15 00:00:00',
    ])->id;
    $this->booking = BookingFactory::new()->createOne(['session_id' => $session])->id;

    recordAttendance($citra, true)->assertInertiaFlashMissing('toast');
    expect($this->get("/my-sessions/{$session}")->inertiaProps('bookings.0.state'))->toBe('attended');
})->with([
    'member' => [[Role::Instructor, Role::Member]],
    'front desk at a different location' => [[Role::Instructor, Role::FrontDesk]],
]);

test('a cancelled booking gets no record and is not in the list', function (BookingState $state) {
    $this->travelTo('2027-01-15 01:10:00');
    $kept = $this->booking;
    $this->booking = BookingFactory::new()->createOne(['session_id' => $this->session, 'state' => $state])->id;

    recordAttendance($this->ayu, true)->assertInertiaFlash('toast.message', 'Booking ini tidak aktif lagi.');
    expect(array_column($this->get("/my-sessions/{$this->session}")->inertiaProps('bookings'), 'id'))->toBe([$kept]);
})->with([BookingState::CancelledInTime, BookingState::CancelledLate, BookingState::CancelledByStudio]);

test('the record needs an answer', function () {
    $this->travelTo('2027-01-15 01:10:00');

    $this->actingAs($this->ayu)->put("/bookings/{$this->booking}/attendance", ['attended' => ''])
        ->assertSessionHasErrors(['attended' => 'Kehadiran wajib diisi.']);
    $this->put('/bookings/999999/attendance', ['attended' => true])->assertNotFound();
});

test('the instructor sees the name and the spot of each member, in the order of the room', function () {
    foreach ([['Rina Hartono', 2, 1, 'M1'], ['Putri Maharani', 1, 1, 'R1']] as [$name, $row, $column, $label]) {
        BookingFactory::new()->createOne([
            'session_id' => $this->session,
            'spot_id' => spotAt($row, $column, $label),
            'member_id' => User::factory()->createOne(['name' => $name])->id,
        ]);
    }

    $response = $this->actingAs($this->ayu)->get("/my-sessions/{$this->session}")->assertInertia(fn (Page $page) => $page
        ->component('booking/MySession')
        ->where('room.location.name', 'Kemang')
        ->has('bookings', 3));
    expect(array_map(
        fn (array $booking): string => "{$booking['spot']['label']} {$booking['memberName']}",
        $response->inertiaProps('bookings'),
    ))->toBe(['R1 Putri Maharani', 'R3 Sari Utami', 'M1 Rina Hartono'])
        // An instructor does not need more personal data.
        ->and(array_keys($response->inertiaProps('bookings.0')))->toBe(['id', 'memberName', 'spot', 'state']);
});

test('the list keeps the spot of an old booking after a manager removes it from the room', function () {
    $this->travelTo('2027-01-15 03:00:00');
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $this->actingAs($owner)->put("/locations/rooms/{$this->room}", [
        'name' => 'Ruang', 'rows' => 1, 'columns' => 1, 'version' => 1, 'spots' => [],
    ])->assertInertiaFlash('toast.message', 'Denah disimpan.');

    expect($this->actingAs($this->ayu)->get("/my-sessions/{$this->session}")->inertiaProps('bookings.0.spot.label'))->toBe('R3');
    recordAttendance($this->ayu, true);
    expect(stateOnInstructorPage())->toBe('attended');
});
