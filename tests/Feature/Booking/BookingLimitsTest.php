<?php

declare(strict_types=1);

use App\Modules\Booking\Data\BookingState;
use App\Modules\Schedule\Data\SessionKind;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

// When a member can book a session.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang])->id;
    $this->spot = SpotFactory::new()->createOne(['room_id' => $this->room])->id;
    $this->member = memberWithCredits(5);
});

function groupClass(string $startsAt, array $values = []): int
{
    return SessionFactory::new()->createOne(['room_id' => test()->room, 'starts_at' => $startsAt, ...$values])->id;
}

function bookSession(int $sessionId, bool $sawInTime = true): TestResponse
{
    return test()->actingAs(test()->member)
        ->post("/sessions/{$sessionId}/bookings", bookingForm(test()->spot, sawInTime: $sawInTime));
}

function refusedWith(TestResponse $response, string $message): void
{
    $response->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);
}

test('a member books until 30 days after today, in days at the location', function (string $timeZone, string $now, string $startsAt, bool $isOpen) {
    $this->travelTo($now);
    DB::table('locations')->where('id', $this->kemang)->update(['time_zone' => $timeZone]);
    addCredits($this->member, 5, batch: ['last_valid_on' => '2027-06-01']);
    $session = groupClass($startsAt);

    $response = bookSession($session);

    $isOpen
        ? $response->assertRedirectContains('/bookings/')
        : refusedWith($response, 'Sesi ini belum bisa dibooking.');
})->with([
    // Today is 10 January, and the last day is 9 February.
    'last minute of the last day, Jakarta' => ['Asia/Jakarta', '2027-01-10 03:00:00', '2027-02-09 16:59:00', true],
    'first minute after the last day, Jakarta' => ['Asia/Jakarta', '2027-01-10 03:00:00', '2027-02-09 17:00:00', false],
    'last minute of today, Jakarta' => ['Asia/Jakarta', '2027-01-10 16:59:59', '2027-02-09 17:00:00', false],
    'first moment of the next day, Jakarta' => ['Asia/Jakarta', '2027-01-10 17:00:00', '2027-02-09 17:00:00', true],
    'last minute of the last day, Makassar' => ['Asia/Makassar', '2027-01-10 03:00:00', '2027-02-09 15:59:00', true],
    'first minute after the last day, Makassar' => ['Asia/Makassar', '2027-01-10 03:00:00', '2027-02-09 16:00:00', false],
    'last minute of the last day, Jayapura' => ['Asia/Jayapura', '2027-01-10 03:00:00', '2027-02-09 14:59:00', true],
    'first minute after the last day, Jayapura' => ['Asia/Jayapura', '2027-01-10 03:00:00', '2027-02-09 15:00:00', false],
]);

test('the page of a session that is too far away says when a booking is possible', function () {
    $session = groupClass('2027-02-12 01:00:00');

    expect($this->actingAs($this->member)->get("/sessions/{$session}/book")->inertiaProps('terms.opensOn'))->toBe('2027-01-13');
});

test('the schedule of a member shows the days for a booking', function () {
    expect($this->actingAs($this->member)->get('/schedule')->inertiaProps('days'))
        ->toHaveCount(31)
        ->toContain('2027-01-10', '2027-02-09');
});

test('a member cannot book two sessions that overlap', function (string $startsAt, bool $overlaps) {
    // The first class is from 08.00 to 08.50 in a different room.
    $first = SessionFactory::new()->createOne([
        'starts_at' => '2027-01-12 01:00:00',
        'class_type_id' => ClassTypeFactory::new()->createOne(['name' => 'Reformer Flow'])->id,
    ]);
    BookingFactory::new()->createOne(['session_id' => $first->id, 'member_id' => $this->member->id]);

    $response = bookSession(groupClass($startsAt));

    $overlaps
        ? refusedWith($response, 'Waktu sesi ini bentrok dengan booking Reformer Flow.')
        : $response->assertRedirectContains('/bookings/');
})->with([
    'the same time' => ['2027-01-12 01:00:00', true],
    'the last minute of the first class' => ['2027-01-12 01:49:00', true],
    'immediately after the first class' => ['2027-01-12 01:50:00', false],
    'until the first minute of the first class' => ['2027-01-12 00:11:00', true],
    'immediately before the first class' => ['2027-01-12 00:10:00', false],
]);

test('a cancelled booking and a booking of a different member do not overlap', function () {
    foreach ([
        ['member_id' => $this->member->id, 'state' => BookingState::CancelledInTime],
        ['member_id' => $this->member->id, 'state' => BookingState::CancelledLate],
        ['member_id' => $this->member->id, 'state' => BookingState::CancelledByStudio],
        [],
    ] as $booking) {
        BookingFactory::new()->createOne([
            'session_id' => SessionFactory::new()->createOne(['starts_at' => '2027-01-12 01:00:00'])->id,
            ...$booking,
        ]);
    }

    bookSession(groupClass('2027-01-12 01:00:00'))->assertRedirectContains('/bookings/');
});

test('a private session cannot get a booking', function () {
    refusedWith(bookSession(groupClass('2027-01-12 01:00:00', ['kind' => SessionKind::Private])), 'Sesi ini bukan kelas grup.');
});

test('the page says before the booking that a cancel will not return the credit', function (string $startsAt, bool $isInTime) {
    $session = groupClass($startsAt);

    expect($this->actingAs($this->member)->get("/sessions/{$session}/book/{$this->spot}")->inertiaProps('terms.isInTime'))->toBe($isInTime);
    bookSession($session, sawInTime: $isInTime)->assertRedirectContains('/bookings/');
})->with([
    'exactly 12 hours before the start' => ['2027-01-10 15:00:00', true],
    'one second later' => ['2027-01-10 14:59:59', false],
]);

test('the time limit passes while the page is open: the member must see this before the booking', function () {
    $session = groupClass('2027-01-10 14:59:59');

    refusedWith(bookSession($session, sawInTime: true), 'Belum dibooking: batas pembatalan baru saja lewat, jadi kredit tidak kembali jika batal. Cek lagi, lalu booking.');
    expect($this->get('/bookings')->inertiaProps('bookings'))->toBe([]);
});

test('the page before the booking shows the spot, the credit and its last valid day', function () {
    $session = groupClass('2027-01-12 01:00:00');

    $this->actingAs($this->member)->get("/sessions/{$session}/book/{$this->spot}")->assertInertia(fn ($page) => $page
        ->component('booking/ReviewBooking')
        ->where('spot.label', 'R1')
        ->where('terms.credits.name', '10 Kelas')
        ->where('terms.credits.left', 5)
        ->where('terms.credits.lastValidOn', '2027-02-07')
        ->where('terms.cancelUntil', '2027-01-11T13:00:00.000000Z'));
});

test('without a possible booking, the page with the last check opens the room map', function (Closure $change) {
    $session = groupClass('2027-01-12 01:00:00');
    $change($session);

    $this->actingAs($this->member)->get("/sessions/{$session}/book/{$this->spot}")->assertRedirect("/sessions/{$session}/book");
})->with([
    'the spot is taken' => fn (int $session) => BookingFactory::new()->createOne(['session_id' => $session, 'spot_id' => test()->spot]),
    'the member has a spot' => fn (int $session) => BookingFactory::new()->createOne(['session_id' => $session, 'member_id' => test()->member->id]),
    'the session is cancelled' => fn (int $session) => DB::table('sessions')->update(['cancelled_at' => now()]),
    'the session is private' => fn (int $session) => DB::table('sessions')->update(['kind' => SessionKind::Private]),
    'the session started' => fn (int $session) => test()->travelTo('2027-01-12 01:00:01'),
    'the session is too far away' => fn (int $session) => DB::table('sessions')->update(['starts_at' => '2027-03-01', 'ends_at' => '2027-03-02']),
    'no credit' => fn (int $session) => test()->member = memberWithCredits(0),
    'a spot of a different room' => fn (int $session) => test()->spot = SpotFactory::new()->createOne()->id,
]);
