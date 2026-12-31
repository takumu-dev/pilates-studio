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
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['time_zone' => 'Asia/Jakarta'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang])->id;
    $this->ayu = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne(['name' => 'Ayu Lestari'])->id;
    $this->bagas = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne(['name' => 'Bagas Pratama'])->id;
    // On 2 January at 08.00 in Jakarta.
    $this->session = SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-02 01:00:00',
    ])->id;
    $this->address = "/sessions/{$this->session}";
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function changeForm(array $changes = []): array
{
    return ['instructor' => test()->bagas, 'start' => '10:00', 'end' => '11:15', 'version' => 1, ...$changes];
}

/**
 * @return array<string, mixed>
 */
function shownSession(): array
{
    return test()->get(test()->address)->assertOk()->inertiaProps('session');
}

function book(int $session, int $room, BookingState $state = BookingState::Booked): void
{
    BookingFactory::new()->createOne([
        'session_id' => $session,
        'spot_id' => SpotFactory::new()->createOne(['room_id' => $room])->id,
        'state' => $state,
    ]);
}

test('staff change the instructor, the time and the length of one session', function () {
    $this->put($this->address, changeForm())
        ->assertRedirect($this->address)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Sesi sudah diubah.']);

    expect(shownSession())->toMatchArray([
        'instructor' => 'Bagas Pratama',
        'startsAt' => '2027-01-02T03:00:00.000000Z',
        'endsAt' => '2027-01-02T04:15:00.000000Z',
    ]);
});

test('a session can end after midnight, and its own old time does not block it', function () {
    $this->put($this->address, changeForm(['start' => '08:10', 'end' => '09:00']))
        ->assertInertiaFlash('toast.message', 'Sesi sudah diubah.');
    $this->put($this->address, changeForm(['start' => '23:30', 'end' => '00:20', 'version' => 2]))
        ->assertInertiaFlash('toast.message', 'Sesi sudah diubah.');

    expect(shownSession())->toMatchArray([
        'startsAt' => '2027-01-02T16:30:00.000000Z',
        'endsAt' => '2027-01-02T17:20:00.000000Z',
    ]);
});

test('a change that overlaps saves nothing and shows the overlap', function () {
    SessionFactory::new()->createOne(['instructor_id' => $this->bagas, 'starts_at' => '2027-01-02 04:00:00']);

    $this->from($this->address)->put($this->address, changeForm())->assertRedirect($this->address);

    expect(session()->get(SessionKey::FLASH_DATA)['overlaps'])->toHaveCount(1)
        ->and(shownSession())->toMatchArray(['instructor' => 'Ayu Lestari', 'startsAt' => '2027-01-02T01:00:00.000000Z']);
});

test('a page with old values cannot save over a newer change or cancel it', function () {
    $this->put($this->address, changeForm());

    $this->put($this->address, changeForm(['start' => '15:00', 'end' => '16:00']))
        ->assertInertiaFlash('toast.message', 'Orang lain baru saja mengubah sesi ini. Cek data yang baru, lalu ubah lagi.');

    $this->post("{$this->address}/cancel", ['version' => 1])
        ->assertInertiaFlash('toast.message', 'Orang lain baru saja mengubah sesi ini. Cek data yang baru, lalu ubah lagi.');

    expect(shownSession())->toMatchArray(['startsAt' => '2027-01-02T03:00:00.000000Z', 'isCancelled' => false]);
});

test('the present instructor can stay after the last day at the location', function () {
    $citra = User::factory()->createOne()->id;
    $session = SessionFactory::new()->createOne(['room_id' => $this->room, 'instructor_id' => $citra, 'starts_at' => '2027-01-03 01:00:00'])->id;

    $this->put("/sessions/{$session}", changeForm(['instructor' => $citra]))->assertInertiaFlash('toast.message', 'Sesi sudah diubah.');
    $this->put($this->address, changeForm(['instructor' => $citra]))->assertInertiaFlash('toast.message', 'Orang ini bukan instruktur di lokasi ini.');
});

test('a cancelled session stays on the schedule and cannot come back', function () {
    $this->post("{$this->address}/cancel", ['version' => 1])
        ->assertRedirect($this->address)
        ->assertInertiaFlash('toast.message', 'Sesi dibatalkan.');

    $this->get('/schedule?day=2027-01-02')->assertInertia(fn (Page $page) => $page
        ->where('sessions.0.session.id', $this->session)
        ->where('sessions.0.session.isCancelled', true));
    $this->put($this->address, changeForm(['version' => 2]))->assertInertiaFlash('toast.message', 'Sesi ini sudah dibatalkan.');
    $this->post("{$this->address}/cancel", ['version' => 1])->assertInertiaFlash('toast.message', 'Sesi ini sudah dibatalkan.');
});

test('a session that started, or that has a booking, cannot change', function (Closure $prepare, string $message) {
    $prepare->call($this);

    $this->put($this->address, changeForm())->assertInertiaFlash('toast.message', $message);
    $this->post("{$this->address}/cancel", ['version' => 1])->assertInertiaFlash('toast.message', $message);

    expect(shownSession())->toMatchArray(['isCancelled' => false, 'startsAt' => '2027-01-02T01:00:00.000000Z']);
})->with([
    'started' => [
        fn () => $this->travelTo('2027-01-02 01:00:01'),
        'Sesi ini sudah mulai, jadi tidak bisa diubah atau dibatalkan.',
    ],
    'booked' => [
        fn () => book($this->session, $this->room),
        'Sesi ini punya booking, jadi belum bisa diubah atau dibatalkan.',
    ],
]);

test('a cancelled booking does not stop a change', function () {
    book($this->session, $this->room, BookingState::CancelledInTime);

    $this->put($this->address, changeForm())->assertInertiaFlash('toast.message', 'Sesi sudah diubah.');
});

test('a session cannot move to the past', function () {
    $this->travelTo('2027-01-02 00:30:00');

    $this->put($this->address, changeForm(['start' => '07:29', 'end' => '08:19']))
        ->assertInertiaFlash('toast.message', 'Waktu mulai sudah lewat. Pilih waktu lain.');
});

test('staff cannot see, change or cancel a session of a different location', function () {
    $other = SessionFactory::new()->createOne(['starts_at' => '2027-01-02 01:00:00'])->id;
    $message = 'Anda hanya bisa mengatur sesi di lokasi Anda.';

    $this->get("/sessions/{$other}")->assertNotFound();
    $this->put("/sessions/{$other}", changeForm())->assertInertiaFlash('toast.message', $message);
    $this->post("/sessions/{$other}/cancel", ['version' => 1])->assertInertiaFlash('toast.message', $message);

    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());
    expect($this->get("/sessions/{$other}")->inertiaProps('session'))->toMatchArray(['isCancelled' => false, 'version' => 1]);
});

test('a change must have correct values', function (string $field, mixed $wrong) {
    $this->put($this->address, changeForm([$field => $wrong]))->assertSessionHasErrors($field);
})->with([['instructor', null], ['start', '25:00'], ['end', ''], ['end', '10:00'], ['end', '10:09'], ['end', '14:01']]);

test('a cancelled session does not keep the time zone of its location', function () {
    $this->post("{$this->address}/cancel", ['version' => 1]);
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $details = $this->actingAs($owner)->get("/locations/{$this->kemang}")->inertiaProps('details');

    $this->put("/locations/{$this->kemang}", [
        'name' => $details['name'], 'address' => $details['address'], 'time_zone' => 'Asia/Makassar',
        'tax_name' => $details['taxName'], 'tax_rate_percent' => $details['taxRatePercent'],
        'invoice_code' => $details['invoiceCode'], 'version' => $details['version'],
    ]);

    expect($this->get("/locations/{$this->kemang}")->inertiaProps('details.timeZone'))->toBe('Asia/Makassar');
});
