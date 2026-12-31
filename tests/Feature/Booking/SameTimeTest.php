<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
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
            ->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]),
        $members,
    ));

    expect($messages)->toEqualCanonicalizing([
        'Booking berhasil. Tempat Anda: R7.' => 1,
        'R7 baru saja dibooking orang lain. Kredit Anda tidak terpakai. Pilih tempat lain di denah.' => 49,
    ]);

    $bookings = 0;
    $credits = 0;

    foreach ($members as $member) {
        $this->actingAs($member)->get(route('bookings.create', $session->id))->assertInertia(
            function (Page $page) use ($spot, &$bookings, &$credits) {
                $page->where('takenSpotIds', [$spot->id])->etc();
                $bookings += $page->toArray()['props']['ownSpotId'] === $spot->id ? 1 : 0;
                $credits += $page->toArray()['props']['credits'];
            },
        );
    }

    expect($bookings)->toBe(1)->and($credits)->toBe(49);
});

test('10 bookings at the same time with one credit give 1 booking, and the balance is not less than zero', function () {
    $member = memberWithCredits(1);
    $requests = [];

    foreach (range(1, 10) as $number) {
        $room = RoomFactory::new()->create();
        $spot = SpotFactory::new()->create(['room_id' => $room->id]);
        $session = SessionFactory::new()->create(['room_id' => $room->id]);
        $requests[] = fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]);
    }

    expect(sendTogether($requests))->toEqualCanonicalizing([
        'Booking berhasil. Tempat Anda: R1.' => 1,
        'Kredit grup Anda habis.' => 9,
    ]);

    $this->actingAs($member)->get(route('bookings.create', $session->id))
        ->assertInertia(fn (Page $page) => $page->where('credits', 0));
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
                ->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]),
            fn () => $this->actingAs($owner)->put(route('rooms.update', $room->id), [
                'name' => 'Ruang', 'rows' => 1, 'columns' => 1, 'version' => 1, 'spots' => [],
            ]),
        ]);

        expect(array_keys($messages))->toEqualCanonicalizing(array_key_exists('Denah disimpan.', $messages)
            ? ['Denah disimpan.', 'Tempat ini tidak ada di ruangan sesi ini.']
            : ['Booking berhasil. Tempat Anda: R1.', 'R1 punya booking di sesi yang belum selesai, jadi tidak bisa dihapus atau diganti.']);
    }
});
