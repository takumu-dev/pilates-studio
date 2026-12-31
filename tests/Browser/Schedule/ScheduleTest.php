<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\Schedule\Models\Session;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'time_zone' => 'Asia/Jakarta'])->id;
    $this->room = RoomFactory::new()->createOne(['location_id' => $this->kemang, 'name' => 'Ruang Reformer'])->id;
    $this->spot = SpotFactory::new()->createOne(['room_id' => $this->room, 'label' => 'R1'])->id;
    $this->ayu = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne(['name' => 'Ayu Lestari'])->id;
    $this->bagas = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne(['name' => 'Bagas Pratama'])->id;
    $this->basic = ClassTypeFactory::new()->createOne(['name' => 'Reformer Basic'])->id;
    $this->flow = ClassTypeFactory::new()->createOne(['name' => 'Mat Flow', 'minutes' => 60])->id;
});

function makeSession(string $startsAt, int $type, int $instructor): int
{
    return SessionFactory::new()->createOne([
        'room_id' => test()->room, 'starts_at' => $startsAt, 'class_type_id' => $type, 'instructor_id' => $instructor,
    ])->id;
}

test('a session is on its day at the location', function (string $timeZone, string $beforeMidnight, string $midnight) {
    $room = RoomFactory::new()->createOne([
        'location_id' => LocationFactory::new()->createOne(['time_zone' => $timeZone])->id,
    ]);
    SessionFactory::new()->createOne(['room_id' => $room->id, 'starts_at' => $beforeMidnight, 'ends_at' => $midnight]);
    SessionFactory::new()->createOne(['room_id' => $room->id, 'starts_at' => $midnight]);
    $this->actingAs(User::factory()->createOne());

    visit("/schedule?location={$room->location_id}&day=2027-01-01")->resize(360, 740)
        ->assertSee('Jumat, 01 Januari 2027')
        ->assertSee('23.10')
        ->assertDontSee('00.50')
        ->click('[aria-label="Sabtu, 02 Januari 2027"]')
        ->assertSee('–00.50')
        ->assertDontSee('23.10');
})->with([
    'Jakarta' => ['Asia/Jakarta', '2027-01-01 16:10:00', '2027-01-01 17:00:00'],
    'Jayapura' => ['Asia/Jayapura', '2027-01-01 14:10:00', '2027-01-01 15:00:00'],
]);

test('a member filters one day by class type and instructor, and the filters stay for a different day', function () {
    makeSession('2027-01-02 01:00:00', $this->basic, $this->ayu);
    makeSession('2027-01-02 03:00:00', $this->flow, $this->ayu);
    makeSession('2027-01-02 05:00:00', $this->flow, $this->bagas);
    $this->actingAs(User::factory()->createOne());
    $rows = 'document.querySelectorAll("main li").length';

    visit('/schedule?day=2027-01-02')->resize(360, 740)
        ->assertScript($rows, 3)
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->select('main label:nth-of-type(1) select', 'Mat Flow')
        ->assertScript($rows, 2)
        ->select('main label:nth-of-type(2) select', 'Ayu Lestari')
        ->assertScript($rows, 1)
        ->assertSee('10.00')
        ->click('[aria-label="Minggu, 03 Januari 2027"]')
        ->assertSee('Tidak ada kelas yang cocok')
        ->assertNoAccessibilityIssues()
        ->press('Hapus filter')
        ->assertSee('Tidak ada kelas di hari ini')
        ->assertNoJavaScriptErrors();
});

test('only a member can open a session to book it', function (Role $role, int $links) {
    $session = makeSession('2026-12-30 05:00:00', $this->basic, $this->ayu);
    $this->actingAs(User::factory()->withRoles($role, $this->kemang)->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertSee('Reformer Basic')
        ->assertScript("document.querySelectorAll('a[href$=\"/sessions/{$session}/book\"]').length", $links);
})->with([[Role::Member, 1], [Role::Instructor, 0]]);

test('the front desk repeats a class, sees all overlaps, corrects it and saves it', function () {
    makeSession('2027-01-19 11:00:00', $this->flow, $this->ayu);
    makeSession('2027-01-26 11:00:00', $this->flow, $this->bagas);
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertSee('Rabu, 30 Desember 2026')
        ->assertSee('28 Des–3 Jan 2027')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->click('Kelas baru')
        ->select('#class_type', 'Reformer Basic')
        ->assertValue('#minutes', '50')
        ->select('#instructor', 'Ayu Lestari')
        ->fill('#day', '2027-01-05')
        ->fill('#start', '18:30')
        ->click('[role="switch"]')
        ->fill('#repeat_until', '2027-03-30')
        ->assertSee('13 sesi Reformer Basic')
        ->assertSee('Selasa, 18.30–19.20 WIB')
        ->assertSee('1 tempat per sesi')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->press('Simpan 13 sesi')
        ->assertSee('Kelas belum disimpan: 2 dari 13 sesi bentrok')
        ->assertSee('Selasa, 19 Januari 2027, 18.30–19.20')
        ->assertSee('Ayu Lestari mengajar Mat Flow di Kemang, 18.00–18.50.')
        ->assertSee('Ruang Reformer dipakai Mat Flow dengan Bagas Pratama, 18.00–18.50.')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues()
        ->fill('#start', '18:50')
        ->press('Cek dan simpan lagi')
        ->assertSee('13 sesi disimpan.')
        ->assertSee('Selasa, 05 Januari 2027')
        ->assertSee('18.50')
        ->assertNoJavaScriptErrors();
});

test('the front desk changes and cancels a session on a phone', function () {
    $session = makeSession('2027-01-02 01:00:00', $this->basic, $this->ayu);
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());

    visit("/sessions/{$session}")->resize(360, 740)
        ->assertSee('Sabtu, 02 Januari 2027, 08.00–08.50 WIB')
        ->press('Ubah jam atau instruktur')
        ->select('#instructor', 'Bagas Pratama')
        ->fill('#start', '10:15')
        // The length stays.
        ->assertValue('#end', '11:05')
        ->wait(0.5)
        ->assertNoAccessibilityIssues()
        ->press('Simpan jam baru')
        ->assertSee('10.15–11.05 WIB')
        ->assertSee('Bagas Pratama')
        ->press('Batalkan sesi')
        ->click('@confirm-cancel')
        ->assertSee('Dibatalkan')
        ->assertDontSee('Ubah jam atau instruktur')
        ->assertNoJavaScriptErrors();
});

test('a computer shows the full week, and an owner chooses the location and the room', function () {
    makeSession('2026-12-28 01:00:00', $this->basic, $this->ayu);
    makeSession('2027-01-03 01:00:00', $this->flow, $this->bagas);
    $dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    RoomFactory::new()->createOne(['location_id' => $dago, 'name' => 'Ruang Matras']);
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());

    visit('/schedule')->resize(1280, 800)
        ->assertSeeIn('section:nth-of-type(1)', 'Reformer Basic')
        ->assertSeeIn('section:nth-of-type(3)', 'Rab, hari ini')
        ->assertSeeIn('section:nth-of-type(7)', 'Mat Flow')
        ->assertNoAccessibilityIssues()
        ->click('[aria-label="Minggu berikutnya"]')
        ->assertSee('Belum ada sesi di minggu ini')
        ->click('Hari ini')
        ->select('main label:nth-of-type(1) select', 'Dago')
        ->assertQueryStringHas('location', (string) $dago)
        ->assertSee('Belum ada sesi di minggu ini')
        ->assertNoJavaScriptErrors();
});

test('an owner adds a class type and sees it in the history', function () {
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());

    visit('/class-types')->resize(360, 740)
        ->press('Tambah jenis kelas')
        ->fill('#name', 'Mat Flow')
        ->press('Simpan')
        ->assertSee('Nama sudah terdaftar.')
        ->fill('#name', 'Reformer Jumpboard')
        ->fill('#minutes', '45')
        ->press('Simpan')
        ->assertSee('Jenis kelas disimpan.')
        ->assertSee('45 menit')
        ->wait(0.5)
        ->assertNoAccessibilityIssues()
        ->navigate('/history')
        ->assertSee('Reformer Jumpboard, 45 menit')
        ->assertNoJavaScriptErrors();
});

test('a member can always open an own booking, and sees why a different session is closed', function () {
    $member = User::factory()->createOne();
    $full = makeSession('2026-12-30 05:00:00', $this->basic, $this->ayu);
    $cancelled = makeSession('2026-12-30 07:00:00', $this->flow, $this->ayu);
    Session::query()->whereKey($cancelled)->update(['cancelled_at' => now()]);
    BookingFactory::new()->createOne(['session_id' => $full, 'spot_id' => $this->spot, 'member_id' => $member->id]);
    $this->actingAs($member);

    visit('/schedule')->resize(360, 740)
        ->assertSee('Penuh')
        ->assertSee('Dibatalkan')
        ->assertScript('document.querySelectorAll("main li a").length', 1)
        ->click('main li:nth-of-type(1) a')
        ->assertSee('Tempat Anda: R1')
        ->navigate("/sessions/{$cancelled}/book")
        ->assertSee('Sesi ini dibatalkan.')
        ->assertScript('document.querySelectorAll("footer button").length', 0)
        ->assertNoJavaScriptErrors();
});

test('a refused change keeps the form, and a new dialog has no old overlap', function () {
    $session = makeSession('2026-12-30 05:00:00', $this->basic, $this->ayu);
    makeSession('2026-12-30 08:00:00', $this->flow, $this->bagas);
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne());

    visit("/sessions/{$session}")->resize(360, 740)
        ->press('Ubah jam atau instruktur')
        ->fill('#start', '09:00')
        ->press('Simpan jam baru')
        ->assertSee('Waktu mulai sudah lewat. Pilih waktu lain.')
        ->assertValue('#start', '09:00')
        ->fill('#start', '15:10')
        ->press('Simpan jam baru')
        ->assertSee('Perubahan belum disimpan')
        ->assertValue('#start', '15:10')
        ->press('Tidak jadi')
        ->press('Ubah jam atau instruktur')
        ->assertValue('#start', '12:00')
        ->assertDontSee('Perubahan belum disimpan')
        ->assertNoJavaScriptErrors();
});
