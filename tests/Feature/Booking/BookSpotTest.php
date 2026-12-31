<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Credits\Data\CreditKind;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->room = RoomFactory::new()->create([
        'location_id' => LocationFactory::new()->create(['name' => 'Kemang'])->id,
        'name' => 'Ruang Reformer',
    ]);
    $this->r1 = SpotFactory::new()->create(['room_id' => $this->room->id, 'label' => 'R1', 'column' => 1]);
    $this->r2 = SpotFactory::new()->create(['room_id' => $this->room->id, 'label' => 'R2', 'column' => 2]);
    $this->session = SessionFactory::new()->create([
        'room_id' => $this->room->id,
        'class_type_id' => ClassTypeFactory::new()->create(['name' => 'Reformer Basic'])->id,
        'instructor_id' => User::factory()->create(['name' => 'Ayu Lestari'])->id,
        'starts_at' => '2027-01-02 01:00:00',
    ]);
    $this->map = route('bookings.create', $this->session->id);
    $this->book = route('bookings.store', $this->session->id);

    $this->travelTo('2026-12-30 03:00:00');
});

test('a member opens the room map of a session', function () {
    BookingFactory::new()->create(['session_id' => $this->session->id, 'spot_id' => $this->r1->id]);

    $this->actingAs(memberWithCredits(5))->get($this->map)->assertInertia(fn (Page $page) => $page
        ->component('booking/ChooseSpot')
        ->where('session.classType', 'Reformer Basic')
        ->where('session.instructor', 'Ayu Lestari')
        ->where('session.startsAt', '2027-01-02T01:00:00.000000Z')
        ->where('session.endsAt', '2027-01-02T01:50:00.000000Z')
        ->where('room.name', 'Ruang Reformer')
        ->where('room.location.name', 'Kemang')
        ->where('room.location.timeZone', 'Asia/Jakarta')
        ->where('room.columns', 3)
        ->where('room.spots.0.label', 'R1')
        ->where('room.spots.1.label', 'R2')
        ->where('takenSpotIds', [$this->r1->id])
        ->where('ownSpotId', null)
        ->where('credits', 5));
});

test('a booking takes the spot and uses one credit', function () {
    $member = memberWithCredits(5);

    $this->actingAs($member)->from($this->map)->post($this->book, ['spot_id' => $this->r2->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking berhasil. Tempat Anda: R2.']);

    $this->get($this->map)->assertInertia(fn (Page $page) => $page
        ->where('takenSpotIds', [$this->r2->id])
        ->where('ownSpotId', $this->r2->id)
        ->where('credits', 4));
});

test('a different member sees that the spot is taken, but not by whom', function () {
    $this->actingAs(memberWithCredits(1))->post($this->book, ['spot_id' => $this->r2->id, 'version' => 1]);

    $this->actingAs(memberWithCredits(1))->get($this->map)->assertInertia(fn (Page $page) => $page
        ->where('takenSpotIds', [$this->r2->id])
        ->where('ownSpotId', null)
        ->where('credits', 1));
});

test('the room map does not show a cancelled booking or a booking of a different session', function () {
    BookingFactory::new()->create([
        'session_id' => $this->session->id,
        'spot_id' => $this->r1->id,
        'state' => BookingState::CancelledInTime,
    ]);
    BookingFactory::new()->create(['spot_id' => $this->r2->id]);

    $this->actingAs(memberWithCredits(1))->get($this->map)
        ->assertInertia(fn (Page $page) => $page->where('takenSpotIds', []));
});

test('a member can book the same spot again after a cancellation', function (BookingState $cancelled) {
    $member = memberWithCredits(1);
    BookingFactory::new()->create([
        'session_id' => $this->session->id,
        'spot_id' => $this->r1->id,
        'member_id' => $member->id,
        'state' => $cancelled,
    ]);

    $this->actingAs($member)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking berhasil. Tempat Anda: R1.']);
})->with([BookingState::CancelledInTime, BookingState::CancelledLate, BookingState::CancelledByStudio]);

test('a member can book the same spot in two sessions', function () {
    $member = memberWithCredits(1);
    BookingFactory::new()->create(['spot_id' => $this->r1->id, 'member_id' => $member->id]);

    $this->actingAs($member)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking berhasil. Tempat Anda: R1.']);
});

test('a taken spot is refused, and the member keeps the credit and sees the new room map', function () {
    BookingFactory::new()->create(['session_id' => $this->session->id, 'spot_id' => $this->r2->id]);

    $this->actingAs(memberWithCredits(1))->from($this->map)->post($this->book, ['spot_id' => $this->r2->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'R2 baru saja dibooking orang lain. Kredit Anda tidak terpakai. Pilih tempat lain di denah.',
        ]);

    $this->get($this->map)->assertInertia(fn (Page $page) => $page
        ->where('takenSpotIds', [$this->r2->id])
        ->where('ownSpotId', null)
        ->where('credits', 1));
});

test('a member cannot book two spots in one session', function () {
    $member = memberWithCredits(5);
    $this->actingAs($member)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1]);

    $this->from($this->map)->post($this->book, ['spot_id' => $this->r2->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Anda sudah punya tempat di sesi ini.']);

    $this->get($this->map)->assertInertia(fn (Page $page) => $page
        ->where('takenSpotIds', [$this->r1->id])
        ->where('credits', 4));
});

test('a second request for the own spot does not say that a different member has it', function () {
    $this->actingAs(memberWithCredits(5))->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1]);

    $this->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Anda sudah punya tempat di sesi ini.']);
});

test('a member without a credit cannot book, and the spot stays free', function () {
    $this->actingAs(memberWithCredits(0))->from($this->map)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Kredit grup Anda habis.']);

    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('takenSpotIds', []));
});

test('a private credit does not pay for a group class', function () {
    $this->actingAs(memberWithCredits(5, CreditKind::Private));

    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('credits', 0));
    $this->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Kredit grup Anda habis.']);
});

test('the credits of a different member do not pay', function () {
    memberWithCredits(5);

    $this->actingAs(memberWithCredits(0))->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Kredit grup Anda habis.']);
});

test('a member with an empty purchase uses the credit of the next one', function () {
    $member = memberWithCredits(0);
    addCredits($member, 1);

    $this->actingAs($member)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Booking berhasil. Tempat Anda: R1.']);
    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('credits', 0));
});

test('a spot of a different room is refused', function () {
    $other = SpotFactory::new()->create();

    $this->actingAs(memberWithCredits(1))->post($this->book, ['spot_id' => $other->id, 'version' => 1])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Tempat ini tidak ada di ruangan sesi ini.']);
    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('credits', 1)->where('ownSpotId', null));
});

test('a session that is cancelled or that started cannot get a booking', function (array $change, string $message) {
    SessionFactory::new()->newModel()->newQuery()->whereKey($this->session->id)->update($change);
    $member = memberWithCredits(1);

    $this->actingAs($member)->from($this->map)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);

    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('ownSpotId', null)->where('credits', 1));
})->with([
    'cancelled' => [['cancelled_at' => '2026-12-30 02:00:00'], 'Sesi ini dibatalkan.'],
    'started' => [['starts_at' => '2026-12-30 02:59:59'], 'Sesi ini sudah mulai.'],
]);

test('a booking without a spot is a mistake in the form', function () {
    $this->actingAs(memberWithCredits(1))->post($this->book)->assertSessionHasErrors(['spot_id', 'version']);
});

test('a member cannot book from a page with an old time', function () {
    $this->session->update(['starts_at' => '2027-01-02 10:00:00', 'ends_at' => '2027-01-02 10:50:00', 'version' => 2]);
    $member = memberWithCredits(5);

    $this->actingAs($member)->from($this->map)->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])
        ->assertRedirect($this->map)
        ->assertInertiaFlash('toast.message', 'Sesi ini baru saja diubah. Kredit Anda tidak terpakai. Cek waktu yang baru, lalu booking lagi.');

    $this->get($this->map)->assertInertia(fn (Page $page) => $page->where('takenSpotIds', [])->where('credits', 5));
});

test('a session that does not exist is not found', function (int|string $number) {
    $this->actingAs(memberWithCredits(1));

    $this->get(route('bookings.create', $number))->assertNotFound();
    $this->post(route('bookings.store', $number), ['spot_id' => $this->r1->id, 'version' => 1])->assertNotFound();
})->with([999_999, 'too long for an integer' => '9223372036854775808']);

test('only a signed-in user with a confirmed email address can book', function () {
    $this->get($this->map)->assertRedirect(route('login'));
    $this->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create());
    $this->post($this->book, ['spot_id' => $this->r1->id, 'version' => 1])->assertRedirect(route('verification.notice'));
});
