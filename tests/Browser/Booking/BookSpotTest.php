<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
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

function demoMember(): User
{
    return User::query()->where('email', 'test@example.com')->sole();
}

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

test('a member signs in on a phone and books a spot', function () {
    visit('/login')->resize(360, 740)
        ->fill('email', 'test@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/schedule')
        ->assertSee('Kemang')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('nav a[aria-current="date"] + a')
        ->click('main li:nth-of-type(1) a')
        ->assertSee('08.00–08.50')
        ->assertSee('Ayu Lestari')
        ->assertSee('Kredit grup: 5')
        ->assertButtonDisabled('Pilih tempat dulu')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('[aria-label^="R7,"]')
        ->press('Booking R7 sekarang')
        ->assertSee('Booking berhasil. Tempat Anda: R7.')
        // The message is above the text of the page, so it needs its own background.
        ->assertScript('getComputedStyle(document.querySelector("[data-sonner-toast]")).backgroundColor', 'rgb(255, 255, 255)')
        ->assertSee('Tempat Anda: R7')
        ->assertSee('Kredit grup: 4')
        // One spot is the maximum in a session.
        ->assertDisabled('[aria-label^="R3,"]')
        ->assertNoJavaScriptErrors();
});

test('on a phone, the page of a session has a back button and no menu', function () {
    $this->actingAs(demoMember());
    $menu = '[...document.querySelectorAll(\'nav[aria-label="Menu"]\')].some((menu) => menu.checkVisibility())';

    visit('/schedule?day='.tomorrow())->resize(360, 740)
        ->assertScript($menu, true)
        ->click('main li:nth-of-type(2) a')
        ->assertSee('Ruang Reformer')
        ->assertScript($menu, false)
        ->click('[aria-label="Kembali"]')
        ->assertPathIs('/schedule')
        ->assertScript($menu, true);
});

test('a member sees a clear message and the new room map when a different member is faster', function () {
    $session = firstSession();
    $this->actingAs(demoMember());

    $page = visit(route('bookings.create', $session->id, false))->resize(360, 740)
        ->assertSee('5 kosong')
        ->click('[aria-label^="R7,"]')
        ->assertAriaAttribute('[aria-label^="R7,"]', 'pressed', 'true');

    $faster = memberWithCredits(1);
    $spots = array_column(resolve(FindRoom::class)->get($session->roomId)->spots, 'id', 'label');
    resolve(BookSpot::class)->handle($session->id, 1, $spots['R7'], $faster->id);

    $page->press('Booking R7 sekarang')
        ->assertSee('R7 baru saja dibooking orang lain. Kredit Anda tidak terpakai.')
        ->assertSee('4 kosong')
        ->assertSee('Kredit grup: 5')
        ->assertDisabled('[aria-label="R7, Reformer, baris 2, posisi 3, terisi"]')
        ->assertButtonDisabled('Pilih tempat dulu')
        ->click('[aria-label^="R3,"]')
        ->wait(0.5);

    // The message does not cover the button. assertScript() waits, and the message then goes away.
    expect($page->script(<<<'JS'
        () => {
            const button = document.querySelector('footer button');
            const { left, top, width, height } = button.getBoundingClientRect();
            return button.contains(document.elementFromPoint(left + width / 2, top + height / 2));
        }
        JS))->toBeTrue();

    $page->assertSee('R7 baru saja dibooking orang lain.')
        ->press('Booking R3 sekarang')
        ->assertSee('Tempat Anda: R3');
});

test('a member without a credit cannot send a booking', function () {
    $this->actingAs(User::factory()->create());

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->assertSee('Kredit grup: 0')
        ->click('[aria-label^="R7,"]')
        ->assertButtonDisabled('Kredit grup Anda habis.');
});

test('each spot is at its place in the room', function () {
    $this->actingAs(demoMember());
    $place = fn (string $spot, string $side): string => "document.querySelector('[aria-label^=\"{$spot},\"]').getBoundingClientRect().{$side}";

    // R1 to R4 are in the first row, and R5 to R8 are in the second row.
    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->assertScript("{$place('R1', 'right')} < {$place('R4', 'left')}")
        ->assertScript("{$place('R1', 'top')} === {$place('R4', 'top')}")
        ->assertScript("{$place('R1', 'bottom')} < {$place('R5', 'top')}")
        ->assertScript("{$place('R1', 'left')} === {$place('R5', 'left')}");
});

test('the room map works with the keyboard', function () {
    $this->actingAs(demoMember());

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->keys('[aria-label^="R3,"]', 'Tab')
        ->assertScript('document.activeElement.ariaLabel', 'R5, Reformer, baris 2, posisi 1, kosong')
        ->keys('[aria-label^="R5,"]', 'Space')
        ->assertAriaAttribute('[aria-label^="R5,"]', 'pressed', 'true')
        ->keys('button[type="submit"]', 'Enter')
        ->assertSee('Tempat Anda: R5');
});

test('the pages have no serious accessibility problem', function () {
    $this->actingAs(demoMember());

    visit('/schedule?day='.tomorrow())->resize(360, 740)
        ->assertSee('Reformer Flow')
        ->assertNoAccessibilityIssues();

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->click('[aria-label^="R7,"]')
        ->assertSee('Booking R7 sekarang')
        ->assertNoAccessibilityIssues()
        ->press('Booking R7 sekarang')
        ->assertSee('Tempat Anda: R7')
        ->assertNoAccessibilityIssues();
});
