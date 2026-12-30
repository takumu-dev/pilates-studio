<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Queries\ListNextSessions;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Database\Seeders\DatabaseSeeder;

// In the demo data, the first session has five taken spots: R1, R2, R4, R6 and M1.

function firstSession(): SessionData
{
    return resolve(ListNextSessions::class)->get(resolve(ListLocations::class)->get()[0]->id)[0];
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
        ->press('Log in')
        ->assertPathIs('/dashboard')
        ->press('Toggle sidebar')
        ->click('Schedule')
        ->assertPathIs('/schedule')
        ->assertSee('Kemang')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('Reformer Basic')
        ->assertSee('08:00–08:50')
        ->assertSee('Ayu Lestari')
        ->assertSee('Group credits: 5')
        ->assertButtonDisabled('Choose a spot first')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('[aria-label^="R7,"]')
        ->press('Book R7 now')
        ->assertSee('You booked spot R7.')
        ->assertSee('Your spot: R7')
        ->assertSee('Group credits: 4')
        // One spot is the maximum in a session.
        ->assertDisabled('[aria-label^="R3,"]')
        ->assertNoJavaScriptErrors();
});

test('the menu does not stay in front of the page', function () {
    $this->actingAs(demoMember());
    $openMenus = "document.querySelectorAll('[role=dialog]').length";

    $page = visit('/schedule')->resize(360, 740)
        ->click('Reformer Flow')
        ->assertSee('Ruang Reformer')
        ->press('Toggle sidebar')
        ->assertScript($openMenus, 1);
    $page->script('history.back()');
    $page->assertSee('Reformer Flow')->assertScript($openMenus, 0);

    // Also after a tap on the link of the page that is already open.
    $page->press('Toggle sidebar')
        ->assertScript($openMenus, 1)
        ->click('[role=dialog] a[href$="/schedule"]')
        ->assertScript($openMenus, 0);
});

test('a member sees a clear message and the new room map when a different member is faster', function () {
    $session = firstSession();
    $this->actingAs(demoMember());

    $page = visit(route('bookings.create', $session->id, false))->resize(360, 740)
        ->assertSee('5 free')
        ->click('[aria-label^="R7,"]')
        ->assertAriaAttribute('[aria-label^="R7,"]', 'pressed', 'true');

    $faster = User::factory()->create();
    CreditEntryFactory::new()->create([
        'credit_batch_id' => CreditBatchFactory::new()->create([
            'purchase_id' => PurchaseFactory::new()->create(['member_id' => $faster->id])->id,
        ])->id,
    ]);
    $spots = array_column(resolve(FindRoom::class)->get($session->roomId)->spots, 'id', 'label');
    resolve(BookSpot::class)->handle($session->id, $spots['R7'], $faster->id);

    $page->press('Book R7 now')
        ->assertSee('A different member just booked R7. You did not use a credit.')
        ->assertSee('4 free')
        ->assertSee('Group credits: 5')
        ->assertDisabled('[aria-label="R7, Reformer, row 2, position 3, taken"]')
        ->assertButtonDisabled('Choose a spot first')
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

    $page->assertSee('A different member just booked R7.')
        ->press('Book R3 now')
        ->assertSee('Your spot: R3');
});

test('a member without a credit cannot send a booking', function () {
    $this->actingAs(User::factory()->create());

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->assertSee('Group credits: 0')
        ->click('[aria-label^="R7,"]')
        ->assertButtonDisabled('You have no group credit left.');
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
        ->assertScript('document.activeElement.ariaLabel', 'R5, Reformer, row 2, position 1, free')
        ->keys('[aria-label^="R5,"]', 'Space')
        ->assertAriaAttribute('[aria-label^="R5,"]', 'pressed', 'true')
        ->keys('button[type="submit"]', 'Enter')
        ->assertSee('Your spot: R5');
});

test('the pages have no serious accessibility problem', function () {
    $this->actingAs(demoMember());

    visit('/schedule')->resize(360, 740)
        ->assertSee('Reformer Flow')
        ->assertNoAccessibilityIssues();

    visit(route('bookings.create', firstSession()->id, false))->resize(360, 740)
        ->click('[aria-label^="R7,"]')
        ->assertSee('Book R7 now')
        ->assertNoAccessibilityIssues()
        ->press('Book R7 now')
        ->assertSee('Your spot: R7')
        ->assertNoAccessibilityIssues();
});
