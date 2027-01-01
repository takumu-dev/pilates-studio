<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Booking\Data\SeenLimit;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Queries\ListSessions;
use App\Support\LocalDay;
use Database\Seeders\DatabaseSeeder;

// In the demo data, the first session of tomorrow has five taken spots: R1, R2, R4, R6 and M1.

function firstSession(): SessionData
{
    $location = resolve(ListLocations::class)->get()[0]->id;

    return resolve(ListSessions::class)->get($location, tomorrow())[0]->session;
}

function tomorrow(): LocalDay
{
    return resolve(FindLocalDay::class)->get(resolve(ListLocations::class)->get()[0]->id)->addDays(1);
}

function demoUser(string $name): User
{
    return User::query()->where('email', "{$name}@example.com")->sole();
}

const FITS_ON_A_PHONE = 'document.documentElement.scrollWidth <= 360';

beforeEach(function () {
    // In the evening, the time limit for the first session of tomorrow is over.
    $this->travelTo(now('Asia/Jakarta')->setTime(10, 0)->utc());
    $this->seed(DatabaseSeeder::class);
});

test('a member signs in on a phone, checks the credit, and books a spot', function () {
    visit('/login')->resize(360, 740)
        ->fill('email', 'test@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/schedule')
        ->assertSee('Kemang')
        ->assertScript(FITS_ON_A_PHONE)
        ->click('nav a[aria-current="date"] + a')
        ->click('main li:nth-of-type(1) a')
        ->assertSee('08.00–08.50')
        ->assertSee('Ayu Lestari')
        ->assertButtonDisabled('Pilih tempat dulu')
        ->assertScript(FITS_ON_A_PHONE)
        ->click('[aria-label^="R7,"]')
        ->assertSee('Sisa 5 dari Paket Pembukaan')
        ->click('Lanjut dengan R7')
        ->assertSee('Kredit yang dipakai')
        ->assertSee('Paket Pembukaan')
        ->assertSee('supaya kredit kembali')
        ->assertScript(FITS_ON_A_PHONE)
        ->press('Booking R7 sekarang')
        ->assertSee('Booking berhasil')
        // A person who uses the keyboard or a screen reader starts at the result.
        ->assertScript('document.activeElement.textContent.trim()', 'Booking berhasil')
        ->assertScript(FITS_ON_A_PHONE)
        ->click('Lihat booking saya')
        ->assertSee('Reformer Basic · R7')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoJavaScriptErrors();

    // One spot is the maximum in a session.
    visit(route('bookings.create', firstSession()->id, false))
        ->assertSee('Tempat Anda: R7')
        ->assertDisabled('[aria-label^="R3,"]');
});

test('on a phone, the page of a session has a back button and no menu', function () {
    $this->actingAs(demoUser('test'));
    $menu = '[...document.querySelectorAll(\'nav[aria-label="Menu"]\')].some((menu) => menu.checkVisibility())';

    visit('/schedule?day='.tomorrow())->resize(360, 740)
        ->assertScript($menu, true)
        ->click('main li:nth-of-type(2) a')
        ->assertSee('Pilih tempat')
        ->assertScript($menu, false)
        ->click('[aria-label="Kembali"]')
        ->assertPathIs('/schedule')
        ->assertScript($menu, true);
});

test('a member sees a clear message and the new room map when a different member is faster', function () {
    $session = firstSession();
    $this->actingAs(demoUser('test'));

    $page = visit(route('bookings.create', $session->id, false))->resize(360, 740)
        ->assertSee('5 kosong')
        ->click('[aria-label^="R7,"]')
        ->assertAriaAttribute('[aria-label^="R7,"]', 'pressed', 'true')
        ->click('Lanjut dengan R7')
        ->assertSee('Booking R7 sekarang');

    $faster = memberWithCredits(1)->id;
    $spots = array_column(resolve(FindRoom::class)->get($session->roomId)->spots, 'id', 'label');
    resolve(BookSpot::class)->handle($faster, $faster, $session->id, $spots['R7'], $session->version, new SeenLimit(12, isInTime: true));

    $page->press('Booking R7 sekarang')
        ->assertSee('R7 baru saja dibooking orang lain')
        ->assertSee('Kredit Anda tidak terpakai.')
        ->assertSee('4 kosong')
        ->assertDisabled('[aria-label="R7, Reformer, baris 2, posisi 3, terisi"]')
        ->assertButtonDisabled('Pilih tempat dulu')
        ->assertNoAccessibilityIssues()
        ->click('[aria-label^="R3,"]')
        ->assertSee('Sisa 5 dari Paket Pembukaan')
        ->click('Lanjut dengan R3')
        ->press('Booking R3 sekarang')
        ->assertSee('Booking berhasil');
});

test('a member without a credit cannot send a booking', function () {
    $this->actingAs(User::factory()->create());

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->assertSee('Tidak ada kredit untuk kelas ini')
        ->assertDisabled('[aria-label^="R7,"]')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues();
});

test('a booking without a connection shows a message', function () {
    $this->actingAs(demoUser('test'));

    $page = visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->click('[aria-label^="R7,"]')
        ->click('Lanjut dengan R7')
        ->assertSee('Booking R7 sekarang');
    $page->script('window.fetch = () => Promise.reject(new TypeError("Failed to fetch")); XMLHttpRequest.prototype.send = function () { setTimeout(() => this.onerror?.(new ProgressEvent("error"))); };');

    $page->press('Booking R7 sekarang')
        ->assertSee('Koneksi terputus. Periksa internet Anda, lalu coba lagi.')
        ->assertButtonEnabled('Booking R7 sekarang');
});

test('each spot is at its place in the room', function () {
    $this->actingAs(demoUser('test'));
    $place = fn (string $spot, string $side): string => "document.querySelector('[aria-label^=\"{$spot},\"]').getBoundingClientRect().{$side}";

    // R1 to R4 are in the first row, and R5 to R8 are in the second row.
    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->assertScript("{$place('R1', 'right')} < {$place('R4', 'left')}")
        ->assertScript("{$place('R1', 'top')} === {$place('R4', 'top')}")
        ->assertScript("{$place('R1', 'bottom')} < {$place('R5', 'top')}")
        ->assertScript("{$place('R1', 'left')} === {$place('R5', 'left')}");
});

test('a member books with the keyboard', function () {
    $this->actingAs(demoUser('test'));

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->keys('[aria-label^="R3,"]', 'Tab')
        ->assertScript('document.activeElement.ariaLabel', 'R5, Reformer, baris 2, posisi 1, kosong')
        ->keys('[aria-label^="R5,"]', 'Space')
        ->assertAriaAttribute('[aria-label^="R5,"]', 'pressed', 'true')
        ->keys('aside a[href]', 'Enter')
        ->assertSee('Kredit yang dipakai')
        ->keys('button[type="submit"]', 'Enter')
        ->assertSee('Booking berhasil');
});

test('the pages of a booking have no serious accessibility problem', function (int $width) {
    $this->actingAs(demoUser('test'));

    visit('/schedule?day='.tomorrow())->resize($width, 740)
        ->assertSee('Reformer Flow')
        ->assertNoAccessibilityIssues();

    visit(route('bookings.create', firstSession()->id, false))->resize($width, 740)
        ->click('[aria-label^="R7,"]')
        ->assertSee('Lanjut dengan R7')
        ->assertNoAccessibilityIssues()
        ->click('Lanjut dengan R7')
        ->assertSee('Kredit yang dipakai')
        ->assertNoAccessibilityIssues()
        ->press('Booking R7 sekarang')
        ->assertSee('Booking berhasil')
        ->assertNoAccessibilityIssues();
})->with([360, 1280]);

test('a member cancels in time, and the page says that the credit comes back', function () {
    $this->actingAs(demoUser('sri.dewi'));

    visit('/bookings')->resize(360, 740)
        ->assertScript('document.querySelectorAll("main li").length', 2)
        ->click('main li:nth-of-type(1) button')
        ->assertSee('Anda membatalkan tepat waktu.')
        ->assertSee('1 kredit grup kembali')
        // The dialog comes in slowly. Until then, its text has too little contrast.
        ->assertScript('getComputedStyle(document.querySelector("[role=dialog]")).opacity', '1')
        ->assertNoAccessibilityIssues()
        ->click('@confirm-cancel')
        ->assertSee('Booking dibatalkan. 1 kredit grup kembali.')
        ->assertScript('document.querySelectorAll("main li").length', 1)
        ->assertScript('document.activeElement.textContent.trim()', 'Booking saya')
        // The short message comes in slowly. Until then, its color has too little contrast.
        ->assertScript('getComputedStyle(document.querySelector("[data-sonner-toast]")).opacity', '1')
        ->click('Riwayat')
        ->assertSee('Dibatalkan tepat waktu')
        ->assertSee('Batal terlambat')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();
});

test('after the time limit, the page says that the credit is lost before the booking and before the cancel', function () {
    // One hour before the first session of tomorrow.
    $this->travelTo(firstSession()->startsAt->subHour());
    $session = resolve(ListSessions::class)->get(resolve(ListLocations::class)->get()[0]->id, tomorrow()->addDays(-1))[0]->session;
    $this->actingAs(demoUser('test'));

    visit(route('bookings.create', $session->id, false))->resize(360, 740)
        ->click('[aria-label^="R7,"]')
        ->click('Lanjut dengan R7')
        ->assertSee('Kredit tidak akan kembali jika Anda batal')
        ->assertNoAccessibilityIssues()
        ->press('Tetap booking R7')
        ->assertSee('Booking berhasil')
        ->click('Lihat booking saya')
        ->assertSee('Kredit tidak kembali jika batal.')
        ->click('main li:nth-of-type(1) button')
        ->assertSee('Kredit Anda akan hangus')
        ->assertSee('1 kredit grup tidak kembali')
        // The dialog comes in slowly. Until then, its text has too little contrast.
        ->assertScript('getComputedStyle(document.querySelector("[role=dialog]")).opacity', '1')
        ->assertNoAccessibilityIssues()
        ->click('@confirm-cancel')
        ->assertSee('Booking dibatalkan. Kredit tidak kembali.');
});

test('the front desk books for a member and cancels the booking', function (int $width) {
    $this->actingAs(demoUser('rani'));
    $sri = demoUser('sri.dewi')->id;

    visit("/members/{$sri}")->resize($width, 800)
        ->assertSee('Booking berikutnya')
        ->click('Booking')
        ->assertSee('Pilih sesi untuk Sri')
        ->click('nav a[aria-current="date"] + a')
        ->click('main li:nth-of-type(1) a')
        ->click('[aria-label^="R3,"]')
        ->assertSee('Booking R3 untuk Sri')
        ->assertScript("document.documentElement.scrollWidth <= {$width}")
        ->assertNoAccessibilityIssues()
        ->press('Booking R3 untuk Sri')
        ->assertSee('R3 sudah dibooking untuk Sri')
        ->assertScript('document.activeElement.textContent.trim()', 'R3 sudah dibooking untuk Sri')
        ->assertNoAccessibilityIssues()
        ->click('Buka halaman Sri')
        ->assertSee('Reformer Basic · R3')
        ->click('main li:nth-of-type(1) button[aria-label^="Batalkan Reformer Basic"]')
        ->assertSee('Sri membatalkan tepat waktu.')
        ->click('@confirm-cancel')
        ->assertSee('Booking dibatalkan. 1 kredit grup kembali.')
        ->assertScript('document.activeElement.textContent.trim()', 'Booking berikutnya')
        ->assertDontSee('Reformer Basic · R3')
        ->assertNoJavaScriptErrors();
})->with([360, 1280]);

test('the front desk finds a member in the room map, and sells a package when there is no credit', function () {
    $this->actingAs(demoUser('rani'));

    visit(route('member-bookings.create', firstSession()->id, false))->resize(1280, 800)
        ->click('[aria-label^="R3,"]')
        ->fill('search', 'anggraini')
        ->click('Dewi Anggraini')
        ->assertSee('Tidak ada kredit untuk kelas ini')
        ->assertNoAccessibilityIssues()
        ->click('Jual paket')
        ->assertSee('Jual ke Dewi Anggraini');
});

test('an owner changes the two settings and sees the change in the history', function (int $width) {
    $this->actingAs(demoUser('larasati'));

    visit('/studio-settings')->resize($width, 800)
        ->assertValue('cancel_hours', '12')
        ->assertValue('days_ahead', '30')
        ->assertScript("document.documentElement.scrollWidth <= {$width}")
        ->assertNoAccessibilityIssues()
        ->fill('cancel_hours', '24')
        ->fill('days_ahead', '14')
        ->press('Simpan pengaturan')
        ->assertSee('Pengaturan disimpan.')
        ->assertNoJavaScriptErrors();

    visit('/history')->resize($width, 800)
        ->assertSee('Batas pembatalan 24 jam, booking dibuka 14 hari')
        ->assertSee('Batas pembatalan 12 jam, booking dibuka 30 hari');
})->with([360, 1280]);
