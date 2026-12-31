<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Actions\UseCredit;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Data\UseCreditRefusal;
use App\Modules\People\Data\Role;
use App\Modules\Places\Models\Room;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Schedule\Models\Session;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

// The tests with many connections are in this file, so that they do not run at the same time:
// PostgreSQL permits 100 connections.

beforeEach(function () {
    // The other connections see only data that is saved. The next test then gets a new database.
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
});

test('50 requests at the same time for one spot give 1 booking and 1 used credit', function () {
    $room = RoomFactory::new()->create();
    $spot = SpotFactory::new()->create(['room_id' => $room->id, 'label' => 'R7']);
    $session = SessionFactory::new()->create(['room_id' => $room->id]);
    $members = array_map(memberWithCredits(...), array_fill(0, 50, 1));

    $messages = sendTogether(array_map(
        fn (User $member) => fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), bookingForm($spot->id)),
        $members,
    ));

    expect($messages)->toEqualCanonicalizing([
        'no message' => 1,
        'R7 is taken' => 49,
    ]);

    $bookings = 0;
    $credits = 0;

    foreach ($members as $member) {
        $this->actingAs($member)->get(route('bookings.create', $session->id))->assertInertia(
            function (Page $page) use ($spot, &$bookings, &$credits) {
                $page->where('takenSpotIds', [$spot->id])->etc();
                $props = $page->toArray()['props'];
                $bookings += ($props['ownBooking']['spot']['id'] ?? null) === $spot->id ? 1 : 0;
                $credits += $props['terms']['credits']['left'] ?? 0;
            },
        );
    }

    expect($bookings)->toBe(1)->and($credits)->toBe(49);
});

test('10 bookings at the same time with one credit give 1 booking, and the balance is not less than zero', function () {
    $rooms = RoomFactory::new()->count(10)->create();
    $member = memberWithCredits(1);
    $requests = [];

    foreach ($rooms as $number => $room) {
        $spot = SpotFactory::new()->create(['room_id' => $room->id]);
        $session = SessionFactory::new()->create(['room_id' => $room->id, 'starts_at' => now()->addHours(24 + $number)]);
        $requests[] = fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), bookingForm($spot->id));
    }

    expect(sendTogether($requests))->toEqualCanonicalizing([
        'no message' => 1,
        'Tidak ada kredit grup yang berlaku untuk sesi ini.' => 9,
    ]);

    $this->actingAs($member)->get(route('bookings.create', $session->id))
        ->assertInertia(fn (Page $page) => $page->where('terms.credits', null));
});

// A booking also locks the member. A different module can use a credit without that lock.
test('10 uses at the same time of one credit use it only one time', function () {
    $location = LocationFactory::new()->createOne()->id;
    $member = memberWithCredits(1)->id;
    $use = function () use ($member, $location) {
        resolve(UseCredit::class)->handle($member, $member, CreditKind::Group, $location, resolve(FindLocalDay::class)->get($location));

        return response()->noContent();
    };

    expect(sendTogether(array_fill(0, 10, $use)))->toEqualCanonicalizing(['no message' => 1, UseCreditRefusal::NoCredit->value => 9]);
});

test('10 bookings at the same time for sessions that overlap give 1 booking', function () {
    $rooms = RoomFactory::new()->count(10)->create();
    $member = memberWithCredits(10);
    $type = ClassTypeFactory::new()->create(['name' => 'Basic'])->id;
    $requests = [];

    foreach ($rooms as $room) {
        $spot = SpotFactory::new()->create(['room_id' => $room->id]);
        $session = SessionFactory::new()->create(['room_id' => $room->id, 'class_type_id' => $type]);
        $requests[] = fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), bookingForm($spot->id));
    }

    expect(sendTogether($requests))->toEqualCanonicalizing([
        'no message' => 1,
        'Waktu sesi ini bentrok dengan booking Basic.' => 9,
    ]);

    expect($this->actingAs($member)->get('/bookings')->inertiaProps('bookings'))->toHaveCount(1);
    $this->get(route('bookings.create', $session->id))
        ->assertInertia(fn (Page $page) => $page->where('terms.credits.left', 9));
});

test('10 requests at the same time to cancel one booking return 1 credit', function () {
    $room = RoomFactory::new()->create();
    $spot = SpotFactory::new()->create(['room_id' => $room->id]);
    $session = SessionFactory::new()->create(['room_id' => $room->id]);
    $member = memberWithCredits(3);
    $this->actingAs($member)->post(route('bookings.store', $session->id), bookingForm($spot->id));
    $booking = $this->get('/bookings')->inertiaProps('bookings.0.id');

    expect(sendTogether(array_fill(0, 10, fn () => $this->actingAs($member)
        ->post(route('bookings.cancel', $booking), ['expects_credit' => true]))))->toEqualCanonicalizing([
            'Booking dibatalkan. 1 kredit grup kembali.' => 1,
            'Booking ini tidak aktif lagi.' => 9,
        ]);

    $this->actingAs($member)->get(route('bookings.create', $session->id))->assertInertia(fn (Page $page) => $page
        ->where('takenSpotIds', [])
        ->where('terms.credits.left', 3));
});

test('20 sales at the same time at one location give 20 invoice numbers without a gap', function () {
    $this->travelTo('2027-01-01 05:00:00');
    $kemang = LocationFactory::new()->createOne(['invoice_code' => 'KMG'])->id;
    $package = ProductFactory::new()->validAt($kemang)->createOne();
    $staff = User::factory()->withRoles(Role::FrontDesk, $kemang)->createOne();
    $members = User::factory()->count(20)->create()->all();
    $sell = fn (User $member, string $key) => fn () => $this->actingAs($staff)->post("/sales/new/{$member->id}", [
        'product' => $package->id, 'location' => $kemang, 'terms' => $package->toDetails()->fingerprint(), 'sale_key' => $key,
    ]);

    sendTogether(array_map(fn (User $member) => $sell($member, Str::uuid()->toString()), $members));

    $numbers = array_column($this->actingAs($staff)->get('/sales')->inertiaProps('invoices'), 'number');
    expect(collect($numbers)->sort()->values()->all())
        ->toBe(array_map(fn (int $number): string => sprintf('KMG-2027-%04d', $number), range(1, 20)));

    // One form that arrives 5 times at the same time is one sale.
    $messages = sendTogether(array_fill(0, 5, $sell($members[0], Str::uuid()->toString())));
    expect($messages)->toEqualCanonicalizing([
        'no message' => 1,
        'Penjualan ini sudah tercatat dengan invoice KMG-2027-0021. Tidak ada penjualan kedua.' => 4,
    ]);
    expect($this->actingAs($staff)->get('/sales')->inertiaProps('invoices'))->toHaveCount(21);
});

test('a member books a spot while a manager removes it: only one of them succeeds', function () {
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();

    foreach (range(1, 10) as $number) {
        $room = RoomFactory::new()->create();
        $spot = SpotFactory::new()->create(['room_id' => $room->id, 'label' => 'R1']);
        $session = SessionFactory::new()->create(['room_id' => $room->id]);
        $member = memberWithCredits(1);

        $messages = sendTogether([
            fn () => $this->actingAs($member)
                ->post(route('bookings.store', $session->id), bookingForm($spot->id)),
            fn () => $this->actingAs($owner)->put(route('rooms.update', $room->id), [
                'name' => 'Ruang', 'rows' => 1, 'columns' => 1, 'version' => 1, 'spots' => [],
            ]),
        ]);

        expect(array_keys($messages))->toEqualCanonicalizing(array_key_exists('Denah disimpan.', $messages)
            ? ['Denah disimpan.', 'Tempat ini tidak ada di ruangan sesi ini.']
            : ['no message', 'R1 punya booking di sesi yang belum selesai, jadi tidak bisa dihapus atau diganti.']);
    }
});

test('a member books a spot while staff cancel or change the session: only one of them succeeds', function (string $method, string $path, array $form, string $done, string $refused) {
    foreach (range(1, 10) as $number) {
        $room = RoomFactory::new()->createOne();
        $spot = SpotFactory::new()->createOne(['room_id' => $room->id, 'label' => 'R1']);
        $session = SessionFactory::new()->createOne(['room_id' => $room->id]);
        $member = memberWithCredits(1);
        $staff = User::factory()->withRoles(Role::FrontDesk, $room->location_id)->createOne();

        $messages = sendTogether([
            fn () => $this->actingAs($member)
                ->post(route('bookings.store', $session->id), bookingForm($spot->id)),
            fn () => $this->actingAs($staff)->call($method, "/sessions/{$session->id}{$path}", [
                ...$form, 'instructor' => $session->instructor_id,
            ]),
        ]);

        expect(array_keys($messages))->toBeIn([
            ['no message', 'Sesi ini punya booking, jadi belum bisa diubah atau dibatalkan.'],
            [$refused, $done],
        ]);
    }
})->with([
    'cancel' => ['POST', '/cancel', ['version' => 1], 'Sesi dibatalkan.', 'Sesi ini dibatalkan.'],
    'change' => [
        'PUT', '', ['start' => '23:00', 'end' => '23:50', 'version' => 1], 'Sesi sudah diubah.',
        'Sesi ini baru saja diubah. Kredit tidak terpakai. Cek waktu yang baru, lalu booking lagi.',
    ],
]);

test('staff at two locations give two sessions to one instructor at the same time: only one of them is saved', function () {
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();

    foreach (range(1, 10) as $number) {
        $sessions = SessionFactory::new()->count(2)->create();
        $ayu = User::factory()->withRoles(Role::Instructor, ...$sessions->map(
            fn (Session $session): int => Room::query()->findOrFail($session->room_id)->location_id,
        )->all())->createOne();
        $messages = sendTogether($sessions->map(fn (Session $session) => fn () => $this->actingAs($owner)->put(
            "/sessions/{$session->id}",
            ['instructor' => $ayu->id, 'start' => '23:00', 'end' => '23:50', 'version' => 1],
        ))->all());

        expect($messages['Sesi sudah diubah.'] ?? 0)->toBe(1)
            ->and(array_diff(array_keys($messages), ['Sesi sudah diubah.', 'no message', 'Jadwal baru saja berubah. Simpan lagi.']))
            ->toBe([]);
    }
});

test('staff at two locations make a repeat with one instructor at the same time: only one of them is saved', function () {
    [$kemang, $dago] = RoomFactory::new()->count(2)->create()->all();
    $ayu = User::factory()->withRoles(Role::Instructor, $kemang->location_id, $dago->location_id)->createOne();
    $type = ClassTypeFactory::new()->createOne()->id;
    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $start = now()->addYear()->startOfDay();

    foreach (range(1, 10) as $number) {
        $class = [
            'class_type' => $type, 'instructor' => $ayu->id, 'minutes' => 50, 'start' => sprintf('%02d:00', $number),
            'day' => $start->toDateString(), 'repeat_until' => $start->addDays(70)->toDateString(),
        ];
        $messages = sendTogether(array_map(
            fn (int $room) => fn () => $this->actingAs($owner)->post('/sessions', [...$class, 'room' => $room]),
            [$kemang->id, $dago->id, $kemang->id, $dago->id],
        ));

        // The others see the overlaps, or a message to save again. After three deadlocks, the application stops.
        expect($messages['11 sesi disimpan.'] ?? 0)->toBe(1)
            ->and(array_diff(array_keys($messages), ['11 sesi disimpan.', 'no message', 'Jadwal baru saja berubah. Simpan lagi.', 'server error']))
            ->toBe([]);
    }
});
