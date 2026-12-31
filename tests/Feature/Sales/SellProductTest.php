<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Models\CreditBatch;
use App\Modules\People\Data\Role;
use App\Modules\Places\Models\Location;
use App\Modules\Sales\Models\Product;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'invoice_code' => 'KMG'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago', 'invoice_code' => 'DGO'])->id;
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne(['name' => 'Rani Wijaya']);
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->sari = User::factory()->unverified()->createOne(['name' => 'Sari Utami', 'email' => 'sari@example.com']);
    $this->package = ProductFactory::new()->validAt($this->kemang)->createOne();
});

/**
 * Sends the form of a sale, as Rani at Kemang. The user saw the terms that the product has now.
 *
 * @param  array<string, mixed>  $changes
 */
function sell(array $changes = [], ?User $user = null, ?User $member = null): TestResponse
{
    $test = test();
    $member ??= $test->sari;
    $product = Product::query()->find($changes['product'] ?? $test->package->id);

    return $test->actingAs($user ?? $test->rani)->from("/sales/new/{$member->id}")->post("/sales/new/{$member->id}", [
        'product' => $test->package->id,
        'location' => $test->kemang,
        'terms' => $product?->toDetails()->fingerprint(),
        'sale_key' => Str::uuid()->toString(),
        ...$changes,
    ]);
}

/**
 * @return array<string, mixed> the invoice that the last sale shows
 */
function soldInvoice(TestResponse $response): array
{
    $response->assertRedirectContains('/sales/');

    return test()->get($response->headers->get('Location'))->assertOk()->inertiaProps('invoice');
}

/**
 * @return int the group credits that the member sees at a booking
 */
function groupCredits(User $member): int
{
    $member->markEmailAsVerified();

    return test()->actingAs($member)
        ->get(route('bookings.create', SessionFactory::new()->createOne()->id))
        ->inertiaProps('credits');
}

test('the page of the sale shows what the member can buy today, with the tax and the valid days', function () {
    ProductFactory::new()->validAt($this->kemang, $this->dago)->createOne([
        'name' => '5 Sesi', 'credit_kind' => CreditKind::Private, 'credits' => 5, 'valid_days' => 90,
        'price_rupiah' => Rupiah::fromInt(3_250_000),
    ]);
    ProductFactory::new()->createOne(['is_on_sale' => false]);

    $this->actingAs($this->rani)->get("/sales/new/{$this->sari->id}")->assertInertia(fn (Page $page) => $page
        ->component('sales/SellProduct')
        ->where('member.name', 'Sari Utami')
        ->where('member.isEmailConfirmed', false)
        ->where('ownLocations', [['id' => $this->kemang, 'name' => 'Kemang', 'timeZone' => 'Asia/Jakarta']])
        ->where('location', ['id' => $this->kemang, 'taxName' => 'PBJT', 'taxRatePercent' => 10])
        ->has('offers', 2)
        ->where('offers.0.product.details.name', '10 Kelas')
        ->where('offers.0.product.details.price', 2_250_000)
        ->where('offers.0.tax', 204_545)
        ->where('offers.0.firstValidOn', '2026-12-30')
        ->where('offers.0.lastValidOn', '2027-02-27')
        ->where('offers.1.product.details.creditKind', 'private')
        ->where('offers.1.product.details.locationIds', [$this->kemang, $this->dago]));
});

test('a sale at the front desk is one step: the invoice is paid and the credits start', function () {
    expect(groupCredits($this->sari))->toBe(0);

    $invoice = soldInvoice(sell());

    expect($invoice)->toMatchArray([
        'number' => 'KMG-2026-0001',
        'memberId' => $this->sari->id,
        'locationId' => $this->kemang,
        'issuedOn' => '2026-12-30',
        'paidOn' => '2026-12-30',
        'lastValidOn' => '2027-02-27',
        'total' => 2_250_000,
        'taxName' => 'PBJT',
        'taxRatePercent' => 10,
        'tax' => 204_545,
    ])->and($invoice['product'])->toMatchArray(['name' => '10 Kelas', 'credits' => 10, 'locationIds' => [$this->kemang]]);
    expect(groupCredits($this->sari))->toBe(10);
});

test('the credits of a sold package pay for a booking', function () {
    sell();
    $this->sari->markEmailAsVerified();
    $room = RoomFactory::new()->createOne();
    $spot = SpotFactory::new()->createOne(['room_id' => $room->id]);
    $session = SessionFactory::new()->createOne(['room_id' => $room->id]);

    $this->actingAs($this->sari)->post(route('bookings.store', $session->id), ['spot_id' => $spot->id])
        ->assertInertiaFlash('toast.type', 'success');
    expect(groupCredits($this->sari))->toBe(9);
});

test('a package with private credits does not give group credits', function () {
    $private = ProductFactory::new()->validAt($this->kemang)->createOne(['credit_kind' => CreditKind::Private]);

    $invoice = soldInvoice(sell(['product' => $private->id]));

    expect($invoice['product']['creditKind'])->toBe('private')
        ->and(groupCredits($this->sari))->toBe(0);
});

test('a validity of 30 days that starts on 1 March ends on 30 March', function (int $days, string $paid, string $last) {
    $this->travelTo($paid);
    $package = ProductFactory::new()->validAt($this->kemang)->createOne(['valid_days' => $days]);

    expect(soldInvoice(sell(['product' => $package->id])))->toMatchArray(['lastValidOn' => $last]);
    // No page shows the days of the credits at this time, so this test reads them from the database.
    expect(CreditBatch::query()->sole()->only(['first_valid_on', 'last_valid_on']))
        ->toBe(['first_valid_on' => substr($paid, 0, 10), 'last_valid_on' => $last]);
})->with([
    '30 days' => [30, '2027-03-01 05:00:00', '2027-03-30'],
    'one day' => [1, '2027-03-01 05:00:00', '2027-03-01'],
    'over the end of February in a leap year' => [30, '2028-02-15 05:00:00', '2028-03-15'],
]);

test('the first valid day is the day at the location of the sale, up to the last minute', function (string $timeZone, string $time, string $day) {
    $location = LocationFactory::new()->createOne(['time_zone' => $timeZone])->id;
    $this->travelTo($time);

    expect(soldInvoice(sell(['location' => $location], $this->owner)))->toMatchArray(['issuedOn' => $day, 'paidOn' => $day]);
})->with([
    'last minute in Jakarta' => ['Asia/Jakarta', '2027-03-01 16:59:59', '2027-03-01'],
    'midnight in Jakarta' => ['Asia/Jakarta', '2027-03-01 17:00:00', '2027-03-02'],
    'last minute in Makassar' => ['Asia/Makassar', '2027-03-01 15:59:59', '2027-03-01'],
    'midnight in Makassar' => ['Asia/Makassar', '2027-03-01 16:00:00', '2027-03-02'],
    'last minute in Jayapura' => ['Asia/Jayapura', '2027-03-01 14:59:59', '2027-03-01'],
    'midnight in Jayapura' => ['Asia/Jayapura', '2027-03-01 15:00:00', '2027-03-02'],
]);

test('the tax is total × rate ÷ (100 + rate), and half a rupiah is rounded up', function (int $price, int $rate, int $tax) {
    $location = LocationFactory::new()->createOne(['tax_name' => 'PPN', 'tax_rate_percent' => $rate])->id;
    $package = ProductFactory::new()->validAt($location)->createOne(['price_rupiah' => Rupiah::fromInt($price)]);

    expect(soldInvoice(sell(['product' => $package->id, 'location' => $location], $this->owner)))
        ->toMatchArray(['total' => $price, 'taxName' => 'PPN', 'taxRatePercent' => $rate, 'tax' => $tax]);
})->with([
    'below half: 204,545.45' => [2_250_000, 10, 204_545],
    'above half: 145,454.55' => [1_600_000, 10, 145_455],
    'half: 0.5' => [3, 20, 1],
    'half: 1.5' => [3, 100, 2],
    'just below half: 0.45' => [5, 10, 0],
    'no tax' => [2_250_000, 0, 0],
    'a large price' => [1_000_000_000, 11, 99_099_099],
]);

test('a later change of the tax rate does not change an old invoice', function () {
    $first = soldInvoice(sell());
    Location::query()->whereKey($this->kemang)->update(['tax_rate_percent' => 12, 'tax_name' => 'PPN']);

    $this->actingAs($this->rani)->get("/invoices/{$first['id']}")->assertInertia(fn (Page $page) => $page
        ->where('invoice.taxName', 'PBJT')
        ->where('invoice.taxRatePercent', 10)
        ->where('invoice.tax', 204_545));
    expect(soldInvoice(sell()))->toMatchArray(['taxName' => 'PPN', 'taxRatePercent' => 12, 'tax' => 241_071]);
});

test('a purchase keeps the terms from the time of the sale', function () {
    $invoice = soldInvoice(sell());
    $this->actingAs($this->owner)->put("/products/{$this->package->id}", [
        'name' => '8 Kelas', 'credit_kind' => 'private', 'credits' => 8, 'valid_days' => 10, 'price' => 1_000_000,
        'locations' => [$this->dago],
    ])->assertRedirect('/products');

    $page = $this->actingAs($this->rani)->get("/invoices/{$invoice['id']}")->inertiaProps('invoice');

    expect($page)->toBe($invoice)->and(groupCredits($this->sari))->toBe(10);
});

test('nobody can buy a product after the stop, and old purchases continue', function () {
    sell();
    $this->actingAs($this->owner)->delete("/products/{$this->package->id}/sale")->assertRedirect('/products');

    expect($this->actingAs($this->rani)->get("/sales/new/{$this->sari->id}")->inertiaProps('offers'))->toBe([]);
    sell()->assertRedirect("/sales/new/{$this->sari->id}")->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => '10 Kelas sudah tidak dijual. Belum ada yang dicatat.',
    ]);
    expect(groupCredits($this->sari))->toBe(10);

    $this->actingAs($this->owner)->put("/products/{$this->package->id}/sale")->assertRedirect('/products');
    expect(soldInvoice(sell())['number'])->toBe('KMG-2026-0002');
});

test('the sale stops when the product changed after the staff user opened the page', function (array $change) {
    $seen = $this->actingAs($this->rani)->get("/sales/new/{$this->sari->id}")->inertiaProps('offers.0.terms');
    $this->actingAs($this->owner)->put("/products/{$this->package->id}", [
        'name' => '10 Kelas', 'credit_kind' => 'group', 'credits' => 10, 'valid_days' => 60, 'price' => 2_250_000,
        'locations' => [$this->kemang], ...$change,
    ])->assertRedirect('/products');

    sell(['terms' => $seen])->assertRedirect("/sales/new/{$this->sari->id}")->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => '10 Kelas baru saja berubah. Belum ada yang dicatat. Cek paket dan harganya lagi.',
    ]);
    expect(groupCredits($this->sari))->toBe(0);

    $new = $this->actingAs($this->rani)->get("/sales/new/{$this->sari->id}")->inertiaProps('offers.0.terms');
    sell(['terms' => $new])->assertRedirectContains('/sales/');
})->with([
    'a different price' => [['price' => 2_000_000]],
    'fewer credits for the same price' => [['credits' => 8]],
    'fewer days for the same price' => [['valid_days' => 30]],
    'a different kind of credit' => [['credit_kind' => 'private']],
    'a different location' => fn (): array => ['locations' => [$this->dago]],
]);

test('the same form cannot make a second sale', function () {
    $key = Str::uuid()->toString();
    sell(['sale_key' => $key]);

    sell(['sale_key' => $key])->assertRedirect("/sales/new/{$this->sari->id}")->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => 'Penjualan ini sudah tercatat dengan invoice KMG-2026-0001. Tidak ada penjualan kedua.',
    ]);

    expect(groupCredits($this->sari))->toBe(10)
        // The refused sale used no number.
        ->and(soldInvoice(sell())['number'])->toBe('KMG-2026-0002');
});

test('a form that is sent again says that the sale is recorded, also when the product changed or stopped', function () {
    $form = ['sale_key' => Str::uuid()->toString(), 'terms' => $this->package->toDetails()->fingerprint()];
    sell($form);
    $recorded = ['type' => 'error', 'message' => 'Penjualan ini sudah tercatat dengan invoice KMG-2026-0001. Tidak ada penjualan kedua.'];

    $this->package->update(['price_rupiah' => Rupiah::fromInt(2_500_000)]);
    sell($form)->assertInertiaFlash('toast', $recorded);

    $this->actingAs($this->owner)->delete("/products/{$this->package->id}/sale");
    sell($form)->assertInertiaFlash('toast', $recorded);
    expect(groupCredits($this->sari))->toBe(10);
});

test('staff sell only at the own locations', function () {
    sell(['location' => $this->dago])->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Anda hanya bisa menjual di lokasi Anda.']);
    expect(groupCredits($this->sari))->toBe(0);

    $manager = User::factory()->withRoles(Role::Manager, $this->kemang, $this->dago)->withTwoFactor()->createOne();
    expect(soldInvoice(sell(['location' => $this->dago], $manager))['locationId'])->toBe($this->dago);

    // A different own location has its own tax and its own day on the page.
    $page = $this->actingAs($manager)->get("/sales/new/{$this->sari->id}?location={$this->dago}");
    expect($page->inertiaProps('location.id'))->toBe($this->dago)
        ->and($this->actingAs($this->rani)->get("/sales/new/{$this->sari->id}?location={$this->dago}")->inertiaProps('location.id'))->toBe($this->kemang);
});

test('the invoice numbers of a location have no gap and start again each year', function () {
    $this->travelTo('2026-12-31 16:59:59');
    expect(soldInvoice(sell())['number'])->toBe('KMG-2026-0001');
    sell(['terms' => 'old']);
    expect(soldInvoice(sell())['number'])->toBe('KMG-2026-0002')
        ->and(soldInvoice(sell(['location' => $this->dago], $this->owner))['number'])->toBe('DGO-2026-0001');

    $this->travelTo('2026-12-31 17:00:00');
    expect(soldInvoice(sell())['number'])->toBe('KMG-2027-0001');
});

test('after a change of the invoice code, the numbers continue and old invoices keep their number', function () {
    $first = soldInvoice(sell());
    $this->actingAs($this->owner)->put("/locations/{$this->kemang}", [
        'name' => 'Kemang', 'address' => 'Jalan Contoh 1', 'time_zone' => 'Asia/Jakarta',
        'tax_name' => 'PBJT', 'tax_rate_percent' => 10, 'invoice_code' => 'KEM', 'version' => 1,
    ])->assertRedirect('/locations');

    expect(soldInvoice(sell())['number'])->toBe('KEM-2026-0002')
        ->and($this->get("/invoices/{$first['id']}")->inertiaProps('invoice.number'))->toBe('KMG-2026-0001');
});

test('a sale that fails at its last step leaves nothing, also no used invoice number', function () {
    DB::statement('ALTER TABLE payments ADD CONSTRAINT no_payment CHECK (false)');
    sell()->assertServerError();
    DB::statement('ALTER TABLE payments DROP CONSTRAINT no_payment');

    expect($this->actingAs($this->rani)->get('/sales')->inertiaProps('invoices'))->toBe([])
        ->and(sentEmails())->toBe([])
        ->and(groupCredits($this->sari))->toBe(0)
        ->and(soldInvoice(sell())['number'])->toBe('KMG-2026-0001');
});

test('the member gets the invoice and the message about the payment by email', function () {
    $invoice = soldInvoice(sell());

    $emails = sentEmails();
    expect($emails)->toHaveCount(2)
        ->and($emails[0]->getTo()[0]->getAddress())->toBe('sari@example.com')
        ->and($emails[0]->getSubject())->toBe('Invoice KMG-2026-0001')
        ->and($emails[0]->getHtmlBody())->toContain('Rp2.250.000')->not->toContain('Sari')
        ->and($emails[1]->getTo()[0]->getAddress())->toBe('sari@example.com')
        ->and($emails[1]->getSubject())->toBe('Pembayaran diterima untuk invoice KMG-2026-0001')
        ->and($emails[1]->getHtmlBody())->toContain('Rp2.250.000')->not->toContain('Sari')
        ->and(linkIn($emails[0]))->toBe(route('invoices.show', $invoice['id']));

    $this->sari->markEmailAsVerified();
    $this->actingAs($this->sari)->get(linkIn($emails[1]))->assertOk();
});

test('a refused sale sends no email and is not in the history', function () {
    sell(['terms' => 'old']);

    expect(sentEmails())->toBe([])
        ->and($this->actingAs($this->owner)->get('/history')->inertiaProps('changes'))->toBe([]);
});

test('the history has the sale and the payment', function () {
    sell();

    $changes = $this->actingAs($this->owner)->get('/history')->inertiaProps('changes');
    expect($changes)->toHaveCount(2)
        ->and($changes[0])->toMatchArray([
            'kind' => 'payment', 'changedBy' => 'Rani Wijaya', 'person' => 'Sari Utami', 'oldValue' => [],
        ])
        ->and($changes[0]['newValue'])->toEqual([
            'invoice' => 'KMG-2026-0001', 'amount' => 2_250_000, 'method' => 'front_desk', 'receivedOn' => '2026-12-30',
        ])
        ->and($changes[1])->toMatchArray([
            'kind' => 'sale', 'changedBy' => 'Rani Wijaya', 'person' => 'Sari Utami', 'oldValue' => [],
        ])
        ->and($changes[1]['newValue'])->toEqual([
            'invoice' => 'KMG-2026-0001', 'product' => '10 Kelas', 'total' => 2_250_000, 'locationId' => $this->kemang,
        ]);
});

test('a wrong form makes no sale', function (array $changes, string $field) {
    sell($changes)->assertSessionHasErrors($field);
})->with([
    'no product' => [['product' => null], 'product'],
    'an unknown product' => [['product' => 999_999], 'product'],
    'no location' => [['location' => null], 'location'],
    'no terms' => [['terms' => null], 'terms'],
    'no key' => [['sale_key' => 'x'], 'sale_key'],
]);

test('a sale is only for a member', function () {
    $instructor = User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne();

    $this->actingAs($this->rani)->get("/sales/new/{$instructor->id}")->assertNotFound();
    sell(member: $instructor)->assertNotFound();
});

test('staff find each member of the business by name, email address or phone number', function (string $search, array $found) {
    User::factory()->createOne(['name' => 'Dewi Anggraini', 'email' => 'dewi@example.com', 'phone' => '0812 5550 0142']);
    User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne(['name' => 'Dewi Instruktur', 'phone' => null]);

    $page = $this->actingAs($this->rani)->get('/sales/new?'.http_build_query(['search' => $search]));

    expect(array_column($page->inertiaProps('members'), 'name'))->toBe($found);
})->with([
    'part of a name' => ['dewi', ['Dewi Anggraini']],
    'email address' => ['SARI@example', ['Sari Utami']],
    'phone number' => ['5550 0142', ['Dewi Anggraini']],
    'nothing' => ['', []],
    'only spaces' => ['  ', []],
    'a sign with a meaning in the database' => ['%', []],
]);
