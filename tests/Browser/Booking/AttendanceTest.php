<?php

declare(strict_types=1);

use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Schedule\Models\Session;
use App\Modules\Schedule\Queries\ListSessions;
use Database\Seeders\DatabaseSeeder;

// In the demo data, Ayu gives the first session of today at 08.00. It has six taken spots: R1, R2,
// R4, R6, R7 and M1.

// A page asks the server each 30 seconds. A test does not wait for so long.
const FAST_TIMERS = 'const start = window.setInterval; window.setInterval = (run, time) => start(run, Math.min(time, 500));';

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setTime(8, 5)->utc());
    $this->seed(DatabaseSeeder::class);
    $location = resolve(ListLocations::class)->get()[0]->id;
    $today = resolve(FindLocalDay::class)->get($location);
    $this->session = resolve(ListSessions::class)->get($location, $today)[0]->session->id;
});

/**
 * @return string the selector of the choice for the member in this row
 */
function choice(int $row, string $state): string
{
    return "main li:nth-of-type({$row}) label:nth-of-type(".($state === 'attended' ? 1 : 2).')';
}

/**
 * @return string JavaScript that gives the chosen answer of each member, in the order of the page
 */
function chosenAnswers(): string
{
    return "[...document.querySelectorAll('main li:has(fieldset)')].map((row) => row.querySelector('label:has(:checked)')?.textContent.trim() ?? '-').join(', ')";
}

test('an instructor signs in on a phone, records who came, and corrects it', function () {
    $page = visit('/login')->resize(360, 740)
        ->fill('email', 'ayu@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->click('nav.bottom-0 a[href$="/my-sessions"]')
        ->assertSee('Sesi saya')
        ->assertSee('Kemang, Ruang Reformer')
        ->assertSee('6/10')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues()
        ->click("a[href$=\"/my-sessions/{$this->session}\"]")
        ->assertSee('0 dari 6 sudah dicatat.')
        ->assertSee('Putri Maharani')
        ->assertSee('Reformer R1 · Belum dicatat')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues();

    // The instructor does not wait for each answer of the server.
    foreach ([1, 2, 3, 5] as $row) {
        $page->click(choice($row, 'attended'));
    }

    $page->click(choice(4, 'no_show'))
        ->assertSee('5 dari 6 sudah dicatat.')
        ->assertSee('Matras M1 · Belum dicatat')
        ->assertNoAccessibilityIssues()
        ->navigate("/my-sessions/{$this->session}")
        ->assertScript(chosenAnswers(), 'Hadir, Hadir, Hadir, Tidak hadir, Hadir, -')
        ->click(choice(4, 'attended'))
        ->click(choice(6, 'no_show'))
        ->assertSee('6 dari 6 sudah dicatat.')
        ->navigate("/my-sessions/{$this->session}")
        ->assertScript(chosenAnswers(), 'Hadir, Hadir, Hadir, Hadir, Hadir, Tidak hadir')
        ->assertNoJavaScriptErrors();
});

test('the last of many quick choices is the saved one', function () {
    $this->actingAs(demoUser('ayu'));

    $page = visit("/my-sessions/{$this->session}")->resize(360, 740)->assertSee('0 dari 6');
    $page->script(<<<'JS'
        for (const number of [0, 1, 0, 1, 0, 1]) {
            document.querySelectorAll('main li:first-of-type input')[number].click();
        }
        document.querySelectorAll('main li:last-of-type input')[0].click();
    JS);
    // The count has only the saved records, and the last member is the last one to be saved.
    $page->assertSee('2 dari 6 sudah dicatat.')
        ->navigate("/my-sessions/{$this->session}")
        ->assertScript(chosenAnswers(), 'Tidak hadir, -, -, -, -, Hadir');
});

test('without a connection, the page shows that the choice is not saved', function () {
    $this->actingAs(demoUser('ayu'));

    $page = visit("/my-sessions/{$this->session}")->resize(360, 740)->assertSee('0 dari 6');
    $page->script('window.fetch = () => Promise.reject(new TypeError("Failed to fetch")); XMLHttpRequest.prototype.send = function () { setTimeout(() => this.onerror?.(new ProgressEvent("error"))); };');
    $page->click(choice(1, 'attended'))
        ->assertSee('Koneksi terputus.')
        ->assertSee('0 dari 6 sudah dicatat.')
        ->assertScript(chosenAnswers(), '-, -, -, -, -, -');
});

test('before the start, the instructor sees the members and when the attendance starts', function () {
    $this->travelTo(now('Asia/Jakarta')->setTime(7, 50)->utc());
    $this->actingAs(demoUser('ayu'));

    visit("/my-sessions/{$this->session}")->resize(360, 740)
        ->assertSee('Absensi mulai pukul 08.00')
        ->assertSee('6 dari 10 tempat terisi')
        ->assertSee('Rina Hartono')
        ->assertDontSee('Tidak hadir')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues()
        ->resize(1280, 800)
        ->assertVisible('[aria-label="R1, Reformer, baris 1, posisi 1, terisi"]')
        ->assertDontSee('Dipilih')
        ->assertNoAccessibilityIssues()
        ->assertNoJavaScriptErrors();
});

test('the open page of a session changes by itself at the start', function () {
    $this->travelTo(now('Asia/Jakarta')->setTime(7, 59)->utc());
    $this->actingAs(demoUser('ayu'));

    $page = visit('/my-sessions')->resize(360, 740)->assertSee('Sesi saya');
    $page->script(FAST_TIMERS);
    $page->click("a[href$=\"/my-sessions/{$this->session}\"]")->assertSee('Absensi mulai pukul 08.00');

    $this->travelTo(now('Asia/Jakarta')->setTime(8, 0)->utc());
    $page->assertSee('0 dari 6 sudah dicatat.')
        ->click(choice(1, 'attended'))
        ->assertSee('1 dari 6 sudah dicatat.');
});

test('a page that waits for the start goes to the list when the session has a different instructor', function () {
    $this->travelTo(now('Asia/Jakarta')->setTime(7, 50)->utc());
    $this->actingAs(demoUser('ayu'));

    $page = visit('/my-sessions')->resize(360, 740)->assertSee('Sesi saya');
    $page->script(FAST_TIMERS);
    $page->click("a[href$=\"/my-sessions/{$this->session}\"]")->assertSee('Absensi mulai pukul 08.00');

    Session::query()->findOrFail($this->session)->update(['instructor_id' => demoUser('bagas')->id]);
    $page->assertPathIs('/my-sessions')->assertSee('Sesi saya');
});

test('an open page shows the saved record after the application has a new version', function () {
    $ayu = demoUser('ayu');
    $this->actingAs($ayu);
    $page = visit("/my-sessions/{$this->session}")->resize(360, 740)->assertSee('0 dari 6');

    // A new language is also a new version of the pages.
    $ayu->update(['language' => 'en']);
    $page->click(choice(1, 'attended'))
        ->click(choice(2, 'no_show'))
        ->assertSee('2 of 6 recorded.')
        ->assertScript(chosenAnswers(), 'Attended, No-show, -, -, -, -');
});

test('the front desk records the attendance on the page of the session', function () {
    $this->actingAs(demoUser('rani'));

    visit("/sessions/{$this->session}")->resize(360, 740)
        ->assertSee('0 dari 6 sudah dicatat.')
        ->click(choice(6, 'no_show'))
        ->assertSee('1 dari 6 sudah dicatat.')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues()
        ->resize(1280, 800)
        ->assertSee('Ayu Lestari')
        ->assertNoAccessibilityIssues()
        ->navigate("/sessions/{$this->session}")
        ->assertSee('1 dari 6 sudah dicatat.')
        ->assertNoJavaScriptErrors();
});

test('a member sees the attendance in the own history', function () {
    $this->actingAs(demoUser('sri.dewi'));

    visit('/bookings?show=old')->resize(360, 740)
        ->assertSee('Hadir')
        ->assertSee('Tidak hadir')
        ->assertSee('Kredit hangus.');
});

test('the old sessions are one step away', function () {
    $this->actingAs(demoUser('ayu'));

    visit('/my-sessions')->resize(360, 740)
        ->click('Sesi sebelumnya')
        ->assertQueryStringHas('show', 'old')
        ->assertSee('Sesi berikutnya')
        ->assertScript(FITS_ON_A_PHONE)
        ->assertNoAccessibilityIssues()
        ->click('main section:first-of-type li:first-of-type a')
        ->assertSee('Absensi')
        ->assertNoJavaScriptErrors();
});
