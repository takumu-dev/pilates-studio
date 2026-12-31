<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\CancelReason;
use App\Modules\People\Data\Role;
use App\Support\Refusal;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

// The class starts on 15 January at 08.00 in Jakarta. The time limit is on 14 January at 20.00.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $room = RoomFactory::new()->createOne(['location_id' => $this->kemang])->id;
    $this->spot = SpotFactory::new()->createOne(['room_id' => $room])->id;
    $this->session = SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => '2027-01-15 01:00:00']);
    $this->member = memberWithCredits(3);
    $this->actingAs($this->member)->post("/sessions/{$this->session->id}/bookings", bookingForm($this->spot));
    $this->booking = nextBookings()[0]['id'];
});

/**
 * @return list<array<string, mixed>>
 */
function nextBookings(): array
{
    return test()->actingAs(test()->member)->get('/bookings')->inertiaProps('bookings');
}

/**
 * @return list<array<string, mixed>>
 */
function oldBookings(): array
{
    return test()->actingAs(test()->member)->get('/bookings?show=old')->inertiaProps('bookings');
}

function cancelBooking(bool $expectsCredit = true): TestResponse
{
    return test()->actingAs(test()->member)
        ->post('/bookings/'.test()->booking.'/cancel', ['expects_credit' => $expectsCredit]);
}

function creditsLeft(): int
{
    return test()->actingAs(test()->member)->get('/sessions/'.test()->session->id.'/book')->inertiaProps('terms.credits.left') ?? 0;
}

test('a cancel until exactly 12 hours before the start returns the credit', function () {
    expect(creditsLeft())->toBe(2);
    $this->travelTo('2027-01-14 13:00:00');
    expect(nextBookings()[0])->toMatchArray(['isInTime' => true, 'cancelUntil' => '2027-01-14T13:00:00.000000Z']);

    cancelBooking()->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking dibatalkan. 1 kredit grup kembali.']);

    expect(creditsLeft())->toBe(3)
        ->and(nextBookings())->toBe([])
        ->and(oldBookings()[0]['state'])->toBe('cancelled_in_time');
});

test('a cancel one second later loses the credit', function () {
    $this->travelTo('2027-01-14 13:00:01');
    expect(nextBookings()[0]['isInTime'])->toBeFalse();

    cancelBooking(expectsCredit: false)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking dibatalkan. Kredit tidak kembali.']);

    expect(creditsLeft())->toBe(2)
        ->and(oldBookings()[0]['state'])->toBe('cancelled_late');
});

test('the time limit passes while the page is open: the member must see this before the cancel', function () {
    $this->travelTo('2027-01-14 13:00:01');

    cancelBooking(expectsCredit: true)->assertInertiaFlash('toast.type', 'error');

    expect(nextBookings())->toHaveCount(1)->and(creditsLeft())->toBe(2);
});

test('after each cancel the spot is free, and the same or a different member can book it', function (string $time, bool $expectsCredit) {
    $this->travelTo($time);
    cancelBooking($expectsCredit);
    expect($this->get("/sessions/{$this->session->id}/book")->inertiaProps('takenSpotIds'))->toBe([]);

    $this->post("/sessions/{$this->session->id}/bookings", bookingForm($this->spot, sawInTime: $expectsCredit))
        ->assertRedirectContains('/bookings/');
    $this->booking = nextBookings()[0]['id'];
    cancelBooking($expectsCredit);

    $this->actingAs(memberWithCredits(1))
        ->post("/sessions/{$this->session->id}/bookings", bookingForm($this->spot, sawInTime: $expectsCredit))
        ->assertRedirectContains('/bookings/');
})->with(['in time' => ['2027-01-14 13:00:00', true], 'late' => ['2027-01-14 13:00:01', false]]);

test('a returned credit goes back to its purchase, so it keeps its last valid day', function () {
    // This purchase expires first now, but it did not pay for the booking.
    addCredits($this->member, 1, batch: ['last_valid_on' => '2027-01-16']);
    $lastValidOn = nextBookings()[0]['credit']['lastValidOn'];

    cancelBooking();

    expect(oldBookings()[0]['credit'])->toMatchArray(['lastValidOn' => $lastValidOn, 'left' => 3]);
});

test('a booking can be cancelled only one time', function () {
    cancelBooking();

    cancelBooking()->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Booking ini tidak aktif lagi.']);
    expect(creditsLeft())->toBe(3);
});

test('a booking with a record of the attendance cannot be cancelled', function (BookingState $state) {
    DB::table('bookings')->update(['state' => $state]);

    cancelBooking()->assertInertiaFlash('toast.message', 'Booking ini tidak aktif lagi.');
    expect(creditsLeft())->toBe(2);
})->with([BookingState::Attended, BookingState::NoShow]);

test('after the start a booking cannot be cancelled', function () {
    $this->travelTo('2027-01-15 01:00:01');
    expect(nextBookings()[0]['canCancel'])->toBeFalse();

    cancelBooking(expectsCredit: false)
        ->assertInertiaFlash('toast.message', 'Sesi ini sudah mulai, jadi booking tidak bisa dibatalkan.');
    expect(nextBookings()[0]['state'])->toBe('booked');
});

test('a booking of a different member does not exist for a member', function () {
    $this->actingAs(User::factory()->createOne());

    $this->get("/bookings/{$this->booking}")->assertNotFound();
    $this->post("/bookings/{$this->booking}/cancel", ['expects_credit' => true])->assertNotFound();
    expect(nextBookings())->toHaveCount(1);
});

test('a cancel by the studio always returns the credit', function () {
    $this->travelTo('2027-01-14 23:00:00');
    $staff = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne();

    resolve(CancelBooking::class)->handle($staff->id, $this->booking, CancelReason::Studio, expectsCredit: true);

    expect(creditsLeft())->toBe(3)->and(oldBookings()[0]['state'])->toBe('cancelled_by_studio');
});

test('the staff of a different location cannot cancel, for each reason', function (CancelReason $reason) {
    $dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $staff = User::factory()->withRoles(Role::FrontDesk, $dago)->createOne();

    // The page refuses this before the action, so this test calls the public action.
    expect(fn () => resolve(CancelBooking::class)->handle($staff->id, $this->booking, $reason, expectsCredit: true))
        ->toThrow(Refusal::class);
    expect(nextBookings())->toHaveCount(1);
})->with(CancelReason::cases());

test('a session with only cancelled bookings can be changed and cancelled', function () {
    $staff = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne();
    $cancelSession = fn () => $this->actingAs($staff)->post("/sessions/{$this->session->id}/cancel", ['version' => 1]);

    $cancelSession()->assertInertiaFlash('toast.type', 'error');
    cancelBooking();
    $cancelSession()->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Sesi dibatalkan.']);
});

test('the pages show the next bookings and the old bookings with their states', function () {
    foreach ([
        ['2027-01-08 01:00:00', BookingState::Attended],
        ['2027-01-09 01:00:00', BookingState::NoShow],
        ['2027-01-20 01:00:00', BookingState::CancelledByStudio],
        // Nobody recorded the attendance.
        ['2027-01-07 01:00:00', BookingState::Booked],
        ['2027-01-12 01:00:00', BookingState::Booked],
    ] as [$startsAt, $state]) {
        BookingFactory::new()->createOne([
            'member_id' => $this->member->id,
            'session_id' => SessionFactory::new()->createOne(['starts_at' => $startsAt])->id,
            'state' => $state,
        ]);
    }

    expect(array_column(array_column(nextBookings(), 'session'), 'startsAt'))
        ->toBe(['2027-01-12T01:00:00.000000Z', '2027-01-15T01:00:00.000000Z'])
        ->and(array_column(oldBookings(), 'state'))
        ->toBe(['cancelled_by_studio', 'no_show', 'attended', 'booked']);
});

test('an old booking keeps a spot that a manager removed', function () {
    DB::table('spots')->update(['removed_at' => now(), 'label' => 'R9']);

    expect(nextBookings()[0]['spot']['label'])->toBe('R9')
        ->and($this->get("/sessions/{$this->session->id}/book")->inertiaProps('ownBooking.spot.label'))->toBe('R9');
});

test('the history of a member has pages', function () {
    BookingFactory::new()->count(21)->create(['member_id' => $this->member->id, 'state' => BookingState::CancelledLate]);

    $first = $this->actingAs($this->member)->get('/bookings?show=old');
    expect($first->inertiaProps('bookings'))->toHaveCount(20)->and($first->inertiaProps('nextPage'))->toBe(2);
    $second = $this->get('/bookings?show=old&page=2');
    expect($second->inertiaProps('bookings'))->toHaveCount(1)->and($second->inertiaProps('nextPage'))->toBeNull();
    // A cancel can remove the last booking of the last page.
    expect($this->get('/bookings?show=old&page=3')->inertiaProps('bookings'))->toHaveCount(1);
});

test('after a booking the page shows the session, the spot and the time limit', function () {
    $this->actingAs($this->member)->get("/bookings/{$this->booking}")->assertInertia(fn ($page) => $page
        ->component('booking/Booked')
        ->where('booking.spot.label', 'R1')
        ->where('booking.location.name', 'Kemang')
        ->where('booking.cancelUntil', '2027-01-14T13:00:00.000000Z'));

    cancelBooking();
    $this->get("/bookings/{$this->booking}")->assertRedirect('/bookings?show=old');
});
