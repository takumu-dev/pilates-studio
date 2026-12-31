<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;

const NO_SIDE_SCROLL = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth';

test('an owner makes a location and a room on a phone', function () {
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());

    visit('/locations')->resize(360, 740)
        ->assertSee('Belum ada lokasi')
        ->click('Tambah lokasi')
        ->fill('name', 'Sanur')
        ->fill('address', 'Jalan Contoh 3, Denpasar')
        ->click('WITA')
        ->assertSee('Semua jam dan tanggal di lokasi ini memakai WITA.')
        ->fill('tax_name', 'PBJT')
        ->fill('tax_rate_percent', '10')
        ->fill('invoice_code', 'snr')
        ->assertSee('Termasuk PBJT 10%')
        ->assertSee('145.455')
        ->assertScript(NO_SIDE_SCROLL)
        ->assertNoAccessibilityIssues()
        ->press('Simpan lokasi')
        ->assertPathIs('/locations')
        ->assertSee('PBJT 10%')
        ->assertSee('SNR')
        ->assertScript(NO_SIDE_SCROLL)
        ->click('Tambah ruang')
        ->fill('name', 'Ruang Reformer')
        ->click('[aria-label="Kurangi Baris"]')
        ->click('[aria-label="Kosong, baris 1, posisi 1"]')
        ->click('[aria-label="Kosong, baris 1, posisi 2"]')
        ->click('[aria-label="Kosong, baris 2, posisi 4"]')
        ->assertSee('Baris 2, posisi 4')
        ->click('Matras')
        ->assertSee('Sanur · 2 reformer, 1 matras')
        ->assertScript(NO_SIDE_SCROLL)
        ->assertNoAccessibilityIssues()
        ->press('Simpan denah')
        ->assertPathIs('/locations')
        ->assertSee('2 reformer, 1 matras')
        ->assertNoJavaScriptErrors();
});

test('a manager changes a room map, and a member sees it', function () {
    $kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $room = RoomFactory::new()->createOne([
        'location_id' => $kemang, 'name' => 'Ruang Reformer', 'rows' => 2, 'columns' => 2,
    ]);

    foreach ([1, 2] as $column) {
        SpotFactory::new()->createOne([
            'room_id' => $room->id, 'label' => "R{$column}", 'row' => 1, 'column' => $column,
        ]);
    }

    $session = SessionFactory::new()->createOne(['room_id' => $room->id]);
    $this->actingAs(User::factory()->withRoles(Role::Manager, $kemang)->withTwoFactor()->createOne());

    visit('/locations')->resize(1280, 800)
        ->assertDontSee('Tambah lokasi')
        ->click('Ruang Reformer')
        ->click('[aria-label="R1, Reformer, baris 1, posisi 1"]')
        ->fill('label', 'A1')
        ->click('[aria-label="R2, Reformer, baris 1, posisi 2"]')
        ->press('Hapus R2')
        ->click('[aria-label="Kosong, baris 2, posisi 2"]')
        // R1 is free now, because the first spot has a different label.
        ->assertValue('label', 'R1')
        ->assertNoAccessibilityIssues()
        ->press('Simpan denah')
        ->assertPathIs('/locations')
        ->assertSee('2 reformer');

    $this->actingAs(memberWithCredits(1));
    visit("/sessions/{$session->id}/book")->resize(360, 740)
        ->assertPresent('[aria-label^="A1, Reformer, baris 1, posisi 1"]')
        ->assertPresent('[aria-label^="R1, Reformer, baris 2, posisi 2"]')
        ->assertScript('document.querySelectorAll(\'section[aria-label="Denah ruangan"] button\').length', 2);
});

test('the page keeps the room map when a spot has a booking', function () {
    $kemang = LocationFactory::new()->createOne()->id;
    $room = RoomFactory::new()->createOne(['location_id' => $kemang, 'rows' => 1, 'columns' => 2]);
    $spot = SpotFactory::new()->createOne(['room_id' => $room->id, 'label' => 'R1', 'row' => 1, 'column' => 1]);
    $session = SessionFactory::new()->createOne(['room_id' => $room->id]);
    $this->actingAs(memberWithCredits(1))->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]);

    $this->actingAs(User::factory()->withRoles(Role::Manager, $kemang)->withTwoFactor()->createOne());
    visit("/locations/rooms/{$room->id}")->resize(360, 740)
        ->click('[aria-label="Kosong, baris 1, posisi 2"]')
        ->click('[aria-label^="R1,"]')
        ->click('Kosong')
        ->press('Simpan denah')
        ->assertSee('R1 punya booking di sesi yang belum selesai')
        ->assertPathIs("/locations/rooms/{$room->id}")
        // The other changes stay in the page.
        ->assertPresent('[aria-label="R2, Reformer, baris 1, posisi 2"]');
});
