<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->manager = User::factory()->withRoles(Role::Manager, $this->kemang)->withTwoFactor()->createOne();
    $this->room = RoomFactory::new()->createOne([
        'location_id' => $this->kemang, 'name' => 'Ruang Reformer', 'rows' => 2, 'columns' => 2,
    ]);
    $this->spot = SpotFactory::new()->createOne([
        'room_id' => $this->room->id, 'label' => 'R1', 'row' => 1, 'column' => 1,
    ]);
    $this->actingAs($this->manager);
});

/**
 * @return array{kind: string, label: string, row: int, column: int}
 */
function spot(string $label, int $row, int $column, string $kind = 'reformer'): array
{
    return ['kind' => $kind, 'label' => $label, 'row' => $row, 'column' => $column];
}

/**
 * @param  list<array<string, mixed>>  $spots
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function roomForm(array $spots, array $changes = []): array
{
    return ['name' => 'Ruang Reformer', 'rows' => 2, 'columns' => 2, 'version' => 1, 'spots' => $spots, ...$changes];
}

test('a manager makes a room, and a member sees its room map in the booking flow', function () {
    $this->post("/locations/{$this->kemang}/rooms", [
        ...roomForm([spot('R1', 1, 1), spot('M1', 3, 2, 'mat')]),
        'name' => 'Ruang Baru', 'rows' => 3,
    ])->assertRedirect('/locations');
    $roomId = $this->get('/locations')->inertiaProps('locations.0.rooms.1.id');
    $session = SessionFactory::new()->createOne(['room_id' => $roomId]);

    $this->actingAs(memberWithCredits(1))->get(route('bookings.create', $session->id))
        ->assertInertia(fn (Page $page) => $page
            ->where('room.name', 'Ruang Baru')
            ->where('room.rows', 3)
            ->where('room.columns', 2)
            ->has('room.spots', 2)
            ->where('room.spots.0.label', 'R1')
            ->where('room.spots.1.label', 'M1')
            ->where('room.spots.1.kind', 'mat')
            ->where('room.spots.1.row', 3)
            ->where('room.spots.1.column', 2));
});

test('a change of the room map keeps the spots that stay, and a booking keeps its spot', function () {
    $session = SessionFactory::new()->createOne(['room_id' => $this->room->id]);
    $member = memberWithCredits(1);
    $this->actingAs($member)->post(route('bookings.store', $session->id), ['spot_id' => $this->spot->id, 'version' => 1]);

    // The label of R1 goes to a new spot.
    $this->actingAs($this->manager)->put("/locations/rooms/{$this->room->id}", roomForm([
        spot('R2', 1, 1), spot('R1', 1, 2), spot('M1', 2, 1, 'mat'),
    ]))->assertRedirect('/locations');

    $this->actingAs($member)->get(route('bookings.create', $session->id))->assertInertia(fn (Page $page) => $page
        ->where('ownSpotId', $this->spot->id)
        ->where('room.spots.0.id', $this->spot->id)
        ->where('room.spots.0.label', 'R2')
        ->where('room.spots.1.label', 'R1')
        ->where('room.spots.2.label', 'M1'));
});

test('two spots change their labels with each other', function () {
    SpotFactory::new()->createOne(['room_id' => $this->room->id, 'label' => 'R2', 'row' => 1, 'column' => 2]);

    $this->put("/locations/rooms/{$this->room->id}", roomForm([spot('R2', 1, 1), spot('R1', 1, 2)]))
        ->assertRedirect('/locations');

    $this->get("/locations/rooms/{$this->room->id}")->assertInertia(fn (Page $page) => $page
        ->has('room.spots', 2)
        ->where('room.spots.0.id', $this->spot->id)
        ->where('room.spots.0.label', 'R2')
        ->where('room.spots.1.label', 'R1'));
});

test('a spot with a booking for a session that did not end cannot go away', function (array $spots) {
    $session = SessionFactory::new()->createOne(['room_id' => $this->room->id]);
    $this->actingAs(memberWithCredits(1))
        ->post(route('bookings.store', $session->id), ['spot_id' => $this->spot->id, 'version' => 1]);
    $path = "/locations/rooms/{$this->room->id}";

    $this->actingAs($this->manager)->from($path)->put($path, roomForm($spots, ['name' => 'Nama baru']))
        ->assertRedirect($path)
        ->assertInertiaFlash('toast.message', 'R1 punya booking di sesi yang belum selesai, jadi tidak bisa dihapus atau diganti.');
    $this->get($path)->assertInertia(fn (Page $page) => $page
        ->where('room.name', 'Ruang Reformer')
        ->has('room.spots', 1)
        ->where('room.spots.0.kind', 'reformer'));

    // After the session, the spot can go away.
    $this->travelTo($session->ends_at);
    $this->put($path, roomForm($spots))->assertRedirect('/locations');
    $this->get($path)->assertInertia(fn (Page $page) => $page->has('room.spots', count($spots)));
})->with([
    'removed' => [[]],
    'a mat in its place' => [[['kind' => 'mat', 'label' => 'M1', 'row' => 1, 'column' => 1]]],
]);

test('a removed spot is free for a new spot with the same label and position', function () {
    $path = "/locations/rooms/{$this->room->id}";

    $this->put($path, roomForm([]))->assertRedirect('/locations');
    $this->put($path, roomForm([spot('R1', 1, 1)], ['version' => 2]))->assertRedirect('/locations');

    $this->get($path)->assertInertia(fn (Page $page) => $page
        ->has('room.spots', 1)
        ->whereNot('room.spots.0.id', $this->spot->id));
});

test('a member cannot book a removed spot', function () {
    $session = SessionFactory::new()->createOne(['room_id' => $this->room->id]);
    $this->put("/locations/rooms/{$this->room->id}", roomForm([]));

    $this->actingAs(memberWithCredits(1))
        ->post(route('bookings.store', $session->id), ['spot_id' => $this->spot->id, 'version' => 1]);

    $this->get(route('bookings.create', $session->id))->assertInertia(fn (Page $page) => $page
        ->where('ownSpotId', null)
        ->where('credits', 1));
});

test('a page with an old room map cannot save over a newer one', function () {
    $path = "/locations/rooms/{$this->room->id}";
    $this->put($path, roomForm([spot('R5', 1, 1)]))->assertRedirect('/locations');

    $this->from($path)->put($path, roomForm([spot('R6', 1, 1)]))
        ->assertRedirect($path)
        ->assertInertiaFlash('toast.message', 'Orang lain baru saja mengubah ruang ini. Buka lagi ruangnya, lalu ulangi perubahan Anda.');

    $this->get($path)->assertInertia(fn (Page $page) => $page->where('room.spots.0.label', 'R5'));
});

test('a room map must have correct values', function (string $field, array $spots, array $changes = []) {
    $this->put("/locations/rooms/{$this->room->id}", roomForm($spots, $changes))->assertInvalid($field);
})->with([
    'no name' => ['name', [], ['name' => '']],
    'no rows' => ['rows', [], ['rows' => 0]],
    'too many columns' => ['columns', [], ['columns' => 9]],
    'no version' => ['version', [], ['version' => null]],
    'a spot outside the map' => ['spots.0.row', [['kind' => 'mat', 'label' => 'M1', 'row' => 3, 'column' => 1]]],
    'an unknown kind' => ['spots.0.kind', [['kind' => 'chair', 'label' => 'C1', 'row' => 1, 'column' => 1]]],
    'no label' => ['spots.0.label', [['kind' => 'mat', 'label' => '', 'row' => 1, 'column' => 1]]],
    'a long label' => ['spots.0.label', [['kind' => 'mat', 'label' => 'MAT12', 'row' => 1, 'column' => 1]]],
    'two spots with one label' => ['spots.1.label', [
        ['kind' => 'mat', 'label' => 'M1', 'row' => 1, 'column' => 1],
        ['kind' => 'mat', 'label' => 'm1', 'row' => 1, 'column' => 2],
    ]],
    'two spots at one position' => ['spots', [
        ['kind' => 'mat', 'label' => 'M1', 'row' => 1, 'column' => 1],
        ['kind' => 'mat', 'label' => 'M2', 'row' => 1, 'column' => 1],
    ]],
]);

test('a manager cannot see or change the rooms of a different location', function () {
    $dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $room = RoomFactory::new()->createOne(['location_id' => $dago, 'name' => 'Ruang Dago']);

    $this->get("/locations/{$dago}/rooms/new")->assertNotFound();
    $this->get("/locations/rooms/{$room->id}")->assertNotFound();

    foreach (['post' => "/locations/{$dago}/rooms", 'put' => "/locations/rooms/{$room->id}"] as $method => $path) {
        $this->from('/locations')->{$method}($path, roomForm([]))
            ->assertRedirect('/locations')
            ->assertInertiaFlash('toast.message', 'Anda hanya bisa mengubah ruang di lokasi Anda.');
    }

    $owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $this->actingAs($owner)->get('/locations')->assertInertia(fn (Page $page) => $page
        ->has('locations.1.rooms', 1)
        ->where('locations.1.rooms.0.name', 'Ruang Dago'));
});
