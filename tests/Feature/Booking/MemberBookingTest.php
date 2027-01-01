<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

// The staff books and cancels for a member.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    [$this->session, $this->spot] = classIn($this->kemang);
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne();
    $this->sari = User::factory()->createOne(['name' => 'Sari Utami']);
    addCredits($this->sari, 3);
});

/**
 * @return array{int, int} the session and a spot
 */
function classIn(int $locationId): array
{
    $room = RoomFactory::new()->createOne(['location_id' => $locationId])->id;

    return [
        SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => '2027-01-15 01:00:00'])->id,
        SpotFactory::new()->createOne(['room_id' => $room, 'label' => 'R3'])->id,
    ];
}

function bookFor(User $member, ?User $staff = null, bool $sawInTime = true): TestResponse
{
    return test()->actingAs($staff ?? test()->rani)->post('/sessions/'.test()->session.'/member-bookings', [
        ...bookingForm(test()->spot, sawInTime: $sawInTime), 'member_id' => $member->id,
    ]);
}

/**
 * @return list<array<string, mixed>>
 */
function bookingsOnMemberPage(): array
{
    return test()->actingAs(test()->rani)->get('/members/'.test()->sari->id)->inertiaProps('bookings');
}

test('the front desk finds a member and sees the credit before the booking', function () {
    $page = "/sessions/{$this->session}/book-for-member";

    $this->actingAs($this->rani)->get($page)->assertInertia(fn ($page) => $page
        ->component('booking/BookForMember')
        ->where('member', null)
        ->where('terms.credits', null)
        ->where('found', []));
    expect($this->get("{$page}?search=Sari%20Utami")->inertiaProps('found.0.id'))->toBe($this->sari->id);
    $this->get("{$page}?member={$this->sari->id}")->assertInertia(fn ($page) => $page
        ->where('member.name', 'Sari Utami')
        ->where('memberBooking', null)
        ->where('terms.credits.left', 3)
        ->where('terms.credits.lastValidOn', '2027-02-07'));
    $this->get("{$page}?member={$this->rani->id}")->assertNotFound();
});

test('the front desk books for a member', function () {
    $response = bookFor($this->sari)->assertRedirectContains('/member-bookings/');

    $this->get($response->headers->get('Location'))->assertInertia(fn ($page) => $page
        ->component('booking/BookedForMember')
        ->where('member.name', 'Sari Utami')
        ->where('booking.spot.label', 'R3')
        ->where('booking.credit.left', 2));
    expect(bookingsOnMemberPage())->toHaveCount(1)
        ->and($this->actingAs($this->sari)->get('/bookings')->inertiaProps('bookings'))->toHaveCount(1)
        ->and($this->actingAs($this->rani)->get("/sessions/{$this->session}/book-for-member?member={$this->sari->id}")
            ->inertiaProps('memberBooking.spot.label'))->toBe('R3');

    // No page shows who used a credit at this time, so this test reads it from the database.
    expect(DB::table('credit_entries')->where('type', 'used')->latest('id')->value('made_by_id'))->toBe($this->rani->id);
});

test('the front desk books for a member who did not confirm the email address or give consent', function () {
    $new = User::factory()->invited()->createOne();
    addCredits($new, 1);

    bookFor($new)->assertRedirectContains('/member-bookings/');
});

test('the staff has the same rules as the member', function (Closure $change, string $message) {
    $change();

    bookFor($this->sari)->assertInertiaFlash('toast.type', 'error');
    expect(session()->get('inertia.flash_data')['toast']['message'])->toStartWith($message);
})->with([
    'a credit' => [fn () => test()->sari = memberWithCredits(0), 'Tidak ada kredit grup'],
    'one spot' => [fn () => bookFor(test()->sari), 'Sudah ada booking di sesi ini.'],
    '30 days' => [fn () => test()->travelTo('2026-12-15'), 'Sesi ini belum bisa dibooking.'],
    'before the start' => [fn () => test()->travelTo('2027-01-15 01:00:01'), 'Sesi ini sudah mulai.'],
    'the time limit' => [fn () => test()->travelTo('2027-01-14 13:00:01'), 'Belum dibooking: batas pembatalan'],
]);

test('staff can book and cancel only at the own locations', function () {
    $tari = User::factory()->withRoles(Role::FrontDesk, $this->dago)->createOne();
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();

    $this->actingAs($tari)->get("/sessions/{$this->session}/book-for-member")->assertNotFound();
    bookFor($this->sari, $tari)->assertInertiaFlash('toast.message', 'Anda hanya bisa mengatur booking di lokasi Anda.');
    expect(bookingsOnMemberPage())->toBe([]);

    bookFor($this->sari, $owner)->assertRedirectContains('/member-bookings/');
    $booking = bookingsOnMemberPage()[0]['id'];

    $this->actingAs($tari)->get("/member-bookings/{$booking}")->assertNotFound();
    $this->post("/member-bookings/{$booking}/cancel", ['expects_credit' => true])->assertNotFound();
    expect(bookingsOnMemberPage())->toHaveCount(1);
});

test('the front desk cancels for a member with the time limit of the member', function (string $time, bool $isInTime, int $left) {
    bookFor($this->sari);
    $booking = bookingsOnMemberPage()[0]['id'];
    $this->travelTo($time);

    $this->post("/member-bookings/{$booking}/cancel", ['expects_credit' => $isInTime])->assertInertiaFlash('toast.type', 'success');
    // The page with the result does not say that the member has the spot.
    $this->get("/member-bookings/{$booking}")->assertRedirect("/members/{$this->sari->id}");

    expect(bookingsOnMemberPage())->toBe([])
        ->and($this->get("/sessions/{$this->session}/book-for-member?member={$this->sari->id}")->inertiaProps('terms.credits.left'))->toBe($left);
})->with([
    'in time' => ['2027-01-14 13:00:00', true, 3],
    'late' => ['2027-01-14 13:00:01', false, 2],
]);

test('the staff selects a session for a member on the schedule of the own locations', function () {
    bookFor($this->sari);

    $this->get("/schedule?member={$this->sari->id}&day=2027-01-15")->assertInertia(fn ($page) => $page
        ->component('schedule/Schedule')
        ->where('member', ['id' => $this->sari->id, 'name' => 'Sari Utami'])
        ->has('locations', 1)
        ->where('bookedSessionIds', [$this->session]));
    // A member cannot look at the bookings of a different member.
    $this->actingAs(User::factory()->createOne())->get("/schedule?member={$this->sari->id}&day=2027-01-15")
        ->assertInertia(fn ($page) => $page->where('member', null)->where('bookedSessionIds', []));
});
