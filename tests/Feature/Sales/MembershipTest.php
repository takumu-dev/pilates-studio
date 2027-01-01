<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\Sales\Data\MembershipMonth;
use App\Modules\Sales\Models\Product;
use App\Support\LocalDay;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2027-01-15 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'invoice_code' => 'KMG'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago', 'invoice_code' => 'DGO'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $this->dewi = User::factory()->createOne(['name' => 'Dewi Anggraini']);
    $this->membership = ProductFactory::new()->membership()->validAt($this->kemang, $this->dago)->createOne();
});

/**
 * Sells a product to Dewi at Kemang. The user saw the terms that the product has now.
 *
 * @param  array<string, mixed>  $changes
 */
function sellToDewi(Product $product, array $changes = []): TestResponse
{
    return test()->actingAs(test()->owner)->post('/sales/new/'.test()->dewi->id, [
        'product' => $product->id,
        'location' => test()->kemang,
        'terms' => $product->refresh()->toDetails()->fingerprint(),
        'sale_key' => Str::uuid()->toString(),
        ...$changes,
    ]);
}

/**
 * @return array<string, mixed> the invoice that the page after the sale shows
 */
function invoiceOf(TestResponse $sale): array
{
    $sale->assertRedirectContains('/sales/');

    return test()->get($sale->headers->get('Location'))->assertOk()->inertiaProps('invoice');
}

/**
 * @return list<array<string, mixed>> the credits that Dewi sees on the own page
 */
function ownCredits(): array
{
    return test()->actingAs(test()->dewi)->get('/credits')->assertOk()->inertiaProps('credits');
}

/**
 * @return bool false when no credit is valid for a class at this time
 */
function dewiBooks(string $startsAt, ?int $locationId = null): bool
{
    $room = RoomFactory::new()->createOne(['location_id' => $locationId ?? test()->kemang])->id;
    $spot = SpotFactory::new()->createOne(['room_id' => $room])->id;
    $session = SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => $startsAt])->id;
    $response = test()->actingAs(test()->dewi)->post("/sessions/{$session}/bookings", bookingForm($spot));

    if (str_contains((string) $response->headers->get('Location'), '/bookings/')) {
        return true;
    }

    $response->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Tidak ada kredit grup yang berlaku untuk sesi ini.']);

    return false;
}

test('an owner adds a membership with credits and a price for each month', function () {
    Product::query()->whereKey($this->membership->id)->update(['is_on_sale' => false]);
    $this->actingAs($this->owner)->post('/products', [
        'type' => 'membership', 'name' => '16 Kelas', 'credits' => 16, 'price' => 2_720_000, 'locations' => [$this->kemang],
        // The fields of a package have no meaning here: a membership gives only group credits.
        'credit_kind' => 'private', 'valid_days' => 30,
    ])->assertRedirect('/products');

    $product = $this->get('/products')->inertiaProps('products.0');
    expect($product['isOnSale'])->toBeTrue()->and($product['details'])->toBe([
        'name' => '16 Kelas',
        'type' => 'membership',
        'creditKind' => 'group',
        'credits' => 16,
        'validDays' => null,
        'price' => 2_720_000,
        'locationIds' => [$this->kemang],
    ]);
    expect($this->get('/history')->inertiaProps('changes.0.newValue'))->toMatchArray(['type' => 'membership', 'validDays' => null]);
});

test('a product keeps its type', function (string $type, array $form) {
    $id = $type === 'membership' ? $this->membership->id : ProductFactory::new()->validAt($this->kemang)->createOne()->id;
    $details = fn (): array => collect($this->actingAs($this->owner)->get('/products')->inertiaProps('products'))->firstWhere('id', $id)['details'];
    $before = $details();

    $this->from("/products/{$id}")->put("/products/{$id}", [
        'name' => 'Baru', 'credits' => 5, 'price' => 100_000, 'locations' => [$this->kemang], ...$form,
    ])->assertRedirect("/products/{$id}")->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => 'Membership tidak bisa menjadi paket, dan paket tidak bisa menjadi membership. Buat produk baru.',
    ]);

    expect($details())->toBe($before);
})->with([
    'a membership as a package' => ['membership', ['type' => 'package', 'credit_kind' => 'group', 'valid_days' => 30]],
    'a package as a membership' => ['package', ['type' => 'membership']],
]);

test('the page of the sale shows the first month and the tax of a membership', function () {
    $offer = $this->actingAs($this->owner)->get("/sales/new/{$this->dewi->id}")->inertiaProps('offers.0');

    expect($offer)->toMatchArray(['firstValidOn' => '2027-01-15', 'lastValidOn' => '2027-02-14', 'tax' => 145_455])
        ->and($offer['product']['details'])->toMatchArray(['type' => 'membership', 'name' => '8 Kelas', 'credits' => 8]);
});

test('the sale of a membership is one step: the first month is paid and its credits start', function () {
    expect(ownCredits())->toBe([]);

    $invoice = invoiceOf(sellToDewi($this->membership));

    expect($invoice)->toMatchArray([
        'number' => 'KMG-2027-0001', 'total' => 1_600_000, 'paidOn' => '2027-01-15', 'lastValidOn' => '2027-02-14',
    ]);
    expect(ownCredits())->toHaveCount(1)->and(ownCredits()[0])->toMatchArray([
        'name' => '8 Kelas', 'productType' => 'membership', 'kind' => 'group', 'locationIds' => [$this->kemang, $this->dago],
        'added' => 8, 'left' => 8, 'firstValidOn' => '2027-01-15', 'lastValidOn' => '2027-02-14',
    ]);
    expect(collect($this->actingAs($this->owner)->get('/history')->inertiaProps('changes'))->firstWhere('kind', 'sale')['newValue'])
        ->toMatchArray(['product' => '8 Kelas', 'productType' => 'membership']);
});

test('the first month starts on the payment day and ends on the day before the same day of the next month', function (string $paid, string $last) {
    $this->travelTo("{$paid} 05:00:00");

    expect(invoiceOf(sellToDewi($this->membership)))->toMatchArray(['paidOn' => $paid, 'lastValidOn' => $last]);
    expect(ownCredits()[0])->toMatchArray(['firstValidOn' => $paid, 'lastValidOn' => $last]);
})->with([
    'the middle of a month' => ['2027-01-15', '2027-02-14'],
    'the first day of a month with 28 days' => ['2027-02-01', '2027-02-28'],
    'the last day of a month with 28 days' => ['2027-02-28', '2027-03-27'],
    'over the end of the year' => ['2027-12-31', '2028-01-30'],
    'day 28, before a month with 28 days' => ['2027-01-28', '2027-02-27'],
    'day 29, before a month with 28 days' => ['2027-01-29', '2027-02-27'],
    'day 30, before a month with 28 days' => ['2027-01-30', '2027-02-27'],
    'day 31, before a month with 28 days' => ['2027-01-31', '2027-02-27'],
    'day 29, before a month with 29 days' => ['2028-01-29', '2028-02-28'],
    'day 31, before a month with 29 days' => ['2028-01-31', '2028-02-28'],
    'day 29 of a leap year' => ['2028-02-29', '2028-03-28'],
    'day 30, before a month with 31 days' => ['2027-04-30', '2027-05-29'],
    'day 31, before a month with 30 days' => ['2027-03-31', '2027-04-29'],
]);

// No page shows a second month at this time, so this test asks the public class.
test('after a short month, the membership uses its start day again', function (string $paid, array $starts) {
    $first = LocalDay::fromString($paid);
    $found = [];

    for ($day = $first; count($found) < count($starts); $day = new MembershipMonth($day, $first->dayOfMonth())->lastDay->addDays(1)) {
        $found[] = (string) $day;
    }

    expect($found)->toBe($starts);
})->with([
    'day 31' => ['2027-01-31', ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30', '2027-05-31']],
    'day 30' => ['2027-01-30', ['2027-01-30', '2027-02-28', '2027-03-30', '2027-04-30']],
    'day 29' => ['2027-01-29', ['2027-01-29', '2027-02-28', '2027-03-29']],
    'day 29 in a leap year' => ['2028-01-29', ['2028-01-29', '2028-02-29', '2028-03-29']],
    'day 28' => ['2027-01-28', ['2027-01-28', '2027-02-28', '2027-03-28']],
    'over the end of the year' => ['2027-11-30', ['2027-11-30', '2027-12-30', '2028-01-30', '2028-02-29', '2028-03-30']],
]);

test('the payment day is the day at the location of the sale', function (string $timeZone, string $time, string $first, string $last) {
    $location = LocationFactory::new()->createOne(['time_zone' => $timeZone])->id;
    $this->travelTo($time);

    expect(invoiceOf(sellToDewi($this->membership, ['location' => $location])))->toMatchArray(['paidOn' => $first, 'lastValidOn' => $last]);
})->with([
    'last minute in Jakarta' => ['Asia/Jakarta', '2027-01-30 16:59:59', '2027-01-30', '2027-02-27'],
    'midnight in Jakarta' => ['Asia/Jakarta', '2027-01-31 17:00:00', '2027-02-01', '2027-02-28'],
    'last minute in Jayapura' => ['Asia/Jayapura', '2027-01-31 14:59:59', '2027-01-31', '2027-02-27'],
    'midnight in Jayapura' => ['Asia/Jayapura', '2027-01-31 15:00:00', '2027-02-01', '2027-02-28'],
]);

test('the credits of a membership pay only up to the last paid day', function () {
    sellToDewi($this->membership);
    $this->travelTo('2027-01-25 03:00:00');

    // Midnight after 14 February, and one minute before it, in Jakarta.
    expect(dewiBooks('2027-02-14 17:00:00'))->toBeFalse()
        ->and(dewiBooks('2027-02-14 16:59:00'))->toBeTrue()
        ->and(ownCredits()[0]['left'])->toBe(7);
});

test('unused credits do not move to the next month', function () {
    sellToDewi($this->membership);
    dewiBooks('2027-01-20 03:00:00');
    expect(ownCredits()[0]['left'])->toBe(7);

    $this->travelTo('2027-02-14 17:00:00');
    expect(ownCredits())->toBe([]);

    sellToDewi($this->membership);
    expect(array_column(ownCredits(), 'left'))->toBe([8]);
});

test('the credits of a membership pay only at its valid locations', function () {
    $onlyDago = ProductFactory::new()->membership()->validAt($this->dago)->createOne();
    sellToDewi($onlyDago);

    expect(dewiBooks('2027-01-20 03:00:00', $this->kemang))->toBeFalse()
        ->and(dewiBooks('2027-01-20 05:00:00', $this->dago))->toBeTrue();
});

test('the credit that expires first pays, from a membership or from a package', function (int $validDays, array $left) {
    $package = ProductFactory::new()->validAt($this->kemang)->createOne(['valid_days' => $validDays]);
    sellToDewi($this->membership);
    sellToDewi($package);
    dewiBooks('2027-01-20 03:00:00');

    expect(array_column(ownCredits(), 'left', 'productType'))->toEqual($left);
})->with([
    'the package ends one day before the membership' => [30, ['package' => 9, 'membership' => 8]],
    'the package ends one day after the membership' => [32, ['membership' => 7, 'package' => 10]],
]);

test('a change of the product does not change a paid month', function () {
    $invoice = invoiceOf(sellToDewi($this->membership));
    $credits = ownCredits();
    $this->actingAs($this->owner)->put("/products/{$this->membership->id}", [
        'type' => 'membership', 'name' => '4 Kelas', 'credits' => 4, 'price' => 900_000, 'locations' => [$this->dago],
    ])->assertRedirect('/products');

    expect($this->get("/invoices/{$invoice['id']}")->inertiaProps('invoice'))->toBe($invoice)
        ->and(ownCredits())->toBe($credits);
});

test('the sale of a membership stops when its price changed after the staff user opened the page', function () {
    $seen = $this->membership->toDetails()->fingerprint();
    $this->membership->update(['price_rupiah' => Rupiah::fromInt(1_700_000)]);

    sellToDewi($this->membership, ['terms' => $seen])->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => '8 Kelas baru saja berubah. Belum ada yang dicatat. Cek produk dan harganya lagi.',
    ]);
    expect(ownCredits())->toBe([]);
});

test('after a stop, nobody can buy the membership, and a paid month stays valid', function () {
    sellToDewi($this->membership);
    $this->actingAs($this->owner)->delete("/products/{$this->membership->id}/sale");

    sellToDewi($this->membership)->assertInertiaFlash('toast', [
        'type' => 'error', 'message' => '8 Kelas sudah tidak dijual. Belum ada yang dicatat.',
    ]);
    expect(array_column(ownCredits(), 'left'))->toBe([8]);
});

test('a member sees only the own credits', function () {
    sellToDewi($this->membership);

    expect($this->actingAs(User::factory()->createOne())->get('/credits')->inertiaProps('credits'))->toBe([]);
});
