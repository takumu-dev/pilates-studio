<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
});

function saveSettings(int|string $cancelHours, int|string $daysAhead, ?int $version = null)
{
    test()->actingAs(test()->owner);

    return test()->put('/studio-settings', [
        'cancel_hours' => $cancelHours,
        'days_ahead' => $daysAhead,
        'version' => $version ?? test()->get('/studio-settings')->inertiaProps('settings.version'),
    ]);
}

test('a new studio has a time limit of 12 hours and opens the bookings 30 days ahead', function () {
    expect($this->actingAs($this->owner)->get('/studio-settings')->inertiaProps('settings'))
        ->toBe(['cancelHours' => 12, 'daysAhead' => 30, 'version' => 1]);
});

test('the owner changes the settings, and the history keeps the old and the new values', function () {
    saveSettings(24, 14)->assertInertiaFlash('toast.message', 'Pengaturan disimpan.');

    expect($this->get('/studio-settings')->inertiaProps('settings'))->toBe(['cancelHours' => 24, 'daysAhead' => 14, 'version' => 2])
        ->and($this->get('/history')->inertiaProps('changes.0'))->toMatchArray([
            'kind' => 'booking_settings',
            'changedBy' => 'Larasati Hadi',
            'oldValue' => ['cancelHours' => 12, 'daysAhead' => 30],
            'newValue' => ['cancelHours' => 24, 'daysAhead' => 14],
        ]);
});

test('two owners cannot overwrite the settings of each other', function () {
    saveSettings(24, 30, version: 1);

    saveSettings(12, 14, version: 1)
        ->assertInertiaFlash('toast.message', 'Pengaturan ini baru saja diubah orang lain. Belum ada yang disimpan. Cek nilai yang baru, lalu ubah lagi.');
    expect($this->get('/studio-settings')->inertiaProps('settings'))->toBe(['cancelHours' => 24, 'daysAhead' => 30, 'version' => 2]);
});

test('the owner changes the time limit while the page is open: the member must see this before the booking', function () {
    $room = RoomFactory::new()->createOne()->id;
    $spot = SpotFactory::new()->createOne(['room_id' => $room])->id;
    $session = SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => '2027-01-15 01:00:00'])->id;
    $member = memberWithCredits(1);
    saveSettings(24, 30);

    $this->actingAs($member)->post("/sessions/{$session}/bookings", bookingForm($spot, sawHours: 12))
        ->assertInertiaFlash('toast.message', 'Belum dibooking: batas pembatalan baru saja berubah. Cek batas yang baru, lalu booking.');
    expect($this->get('/bookings')->inertiaProps('bookings'))->toBe([]);

    $this->post("/sessions/{$session}/bookings", bookingForm($spot, sawHours: 24))->assertRedirectContains('/bookings/');
});

test('the history does not get a line when nothing changed', function () {
    saveSettings(12, 30);

    expect($this->get('/history')->inertiaProps('changes'))->toBe([]);
});

test('wrong settings are a mistake in the form', function (int|string $cancelHours, int|string $daysAhead, string $field) {
    saveSettings($cancelHours, $daysAhead)->assertSessionHasErrors($field);
})->with([
    [-1, 30, 'cancel_hours'], [169, 30, 'cancel_hours'], ['', 30, 'cancel_hours'],
    [12, 0, 'days_ahead'], [12, 91, 'days_ahead'], [12, 'x', 'days_ahead'],
]);

test('the number of days changes the schedule and the bookings', function () {
    $room = RoomFactory::new()->createOne()->id;
    $spot = SpotFactory::new()->createOne(['room_id' => $room])->id;
    $session = SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => '2027-01-13 01:00:00'])->id;
    $member = memberWithCredits(1);

    saveSettings(12, 2);
    expect($this->actingAs($member)->get('/schedule')->inertiaProps('days'))->toBe(['2027-01-10', '2027-01-11', '2027-01-12']);
    $this->post("/sessions/{$session}/bookings", bookingForm($spot))
        ->assertInertiaFlash('toast.message', 'Sesi ini belum bisa dibooking.');

    saveSettings(12, 3);
    $this->actingAs($member)->post("/sessions/{$session}/bookings", bookingForm($spot))->assertRedirectContains('/bookings/');
});

test('a booking keeps the time limit from the time when it was made', function () {
    $room = RoomFactory::new()->createOne()->id;
    $spots = SpotFactory::new()->count(2)->sequence(['label' => 'R1'], ['label' => 'R2', 'column' => 2])->create(['room_id' => $room]);
    $session = SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => '2027-01-15 01:00:00'])->id;
    [$early, $late] = [memberWithCredits(1), memberWithCredits(1)];
    $limitOf = fn (User $member) => $this->actingAs($member)->get('/bookings')->inertiaProps('bookings.0.cancelUntil');

    $this->actingAs($early)->post("/sessions/{$session}/bookings", bookingForm($spots[0]->id));
    saveSettings(48, 30);
    $this->actingAs($late)->post("/sessions/{$session}/bookings", bookingForm($spots[1]->id, sawHours: 48));

    expect($limitOf($early))->toBe('2027-01-14T13:00:00.000000Z')
        ->and($limitOf($late))->toBe('2027-01-13T01:00:00.000000Z');

    // Between the two limits, only the early booking gives the credit back.
    $this->travelTo('2027-01-14 01:00:00');
    foreach ([[$early, 'cancelled_in_time'], [$late, 'cancelled_late']] as [$member, $state]) {
        $booking = $this->actingAs($member)->get('/bookings')->inertiaProps('bookings.0');
        $this->post("/bookings/{$booking['id']}/cancel", ['expects_credit' => $booking['isInTime']]);
        expect($this->get('/bookings?show=old')->inertiaProps('bookings.0.state'))->toBe($state);
    }
});
