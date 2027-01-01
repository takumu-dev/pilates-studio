<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// These tests go around the application: the database itself must refuse the wrong data.

beforeEach(function () {
    $kemang = LocationFactory::new()->createOne(['invoice_code' => 'KMG'])->id;
    $package = ProductFactory::new()->validAt($kemang)->createOne();
    $this->actingAs(User::factory()->withRoles(Role::FrontDesk, $kemang)->createOne())
        ->post('/sales/new/'.User::factory()->createOne()->id, [
            'product' => $package->id, 'location' => $kemang, 'terms' => $package->toDetails()->fingerprint(), 'sale_key' => Str::uuid()->toString(),
        ]);
});

test('the database refuses a change or a deletion of an invoice', function (Closure $change) {
    expect(fn () => DB::transaction(fn () => $change()))->toThrow(QueryException::class, 'An invoice never changes.');
    expect(DB::table('invoices')->sole()->total_rupiah)->toBe(2_250_000);
})->with([
    'total' => fn () => DB::table('invoices')->update(['total_rupiah' => 1]),
    'tax rate' => fn () => DB::table('invoices')->update(['tax_rate_percent' => 12]),
    'number' => fn () => DB::table('invoices')->update(['number' => 'KMG-2026-0009']),
    'a second payment day' => fn () => DB::table('invoices')->update(['paid_on' => '2027-01-05']),
    'no payment day' => fn () => DB::table('invoices')->update(['paid_on' => null]),
    'deletion' => fn () => DB::table('invoices')->delete(),
    'deletion of the full table' => fn () => DB::statement('TRUNCATE invoices CASCADE'),
]);

test('the database refuses a change of an open invoice, except the payment day', function () {
    $open = [...(array) DB::table('invoices')->sole(), 'number' => 'KMG-2026-0002', 'paid_on' => null];
    unset($open['id']);
    $id = DB::table('invoices')->insertGetId($open);
    $invoice = DB::table('invoices')->where('id', $id);

    expect(fn () => DB::transaction(fn () => $invoice->clone()->update(['paid_on' => '2027-01-05', 'total_rupiah' => 1])))
        ->toThrow(QueryException::class, 'An invoice never changes.');
    expect($invoice->clone()->update(['paid_on' => '2027-01-05']))->toBe(1);
});

test('the database refuses the same invoice number a second time', function () {
    $copy = (array) DB::table('invoices')->sole();
    unset($copy['id']);

    expect(fn () => DB::transaction(fn () => DB::table('invoices')->insert($copy)))
        ->toThrow(QueryException::class, 'invoices_number_unique');
});

test('the database refuses a change or a deletion of a payment', function (Closure $change) {
    expect(fn () => DB::transaction(fn () => $change()))->toThrow(QueryException::class, 'A recorded payment never changes.');
    expect(DB::table('payments')->sole()->amount_rupiah)->toBe(2_250_000);
})->with([
    'change' => fn () => DB::table('payments')->update(['amount_rupiah' => 1]),
    'deletion' => fn () => DB::table('payments')->delete(),
    'deletion of the full table' => fn () => DB::table('payments')->truncate(),
]);

test('the database refuses terms and amounts that are not possible', function (string $table, array $wrong, string $rule) {
    $row = [...(array) DB::table($table)->first(), ...$wrong];
    unset($row['id']);

    expect(fn () => DB::transaction(fn () => DB::table($table)->insert($row)))->toThrow(QueryException::class, $rule);
})->with([
    'no credits' => ['products', ['credits' => 0], 'products_terms_are_possible'],
    'no valid days' => ['products', ['valid_days' => 0], 'products_terms_are_possible'],
    'a package without valid days' => ['products', ['valid_days' => null], 'products_terms_are_possible'],
    'a membership with valid days' => ['products', ['type' => 'membership'], 'products_terms_are_possible'],
    'a membership with private credits' => ['products', ['type' => 'membership', 'valid_days' => null, 'credit_kind' => 'private'], 'products_terms_are_possible'],
    'an unknown type' => ['products', ['type' => 'voucher'], 'products_terms_are_possible'],
    'a purchase of a package without valid days' => ['purchases', ['sale_key' => null, 'valid_days' => null], 'purchases_terms_are_possible'],
    'a purchase of a membership with valid days' => ['purchases', ['sale_key' => null, 'product_type' => 'membership'], 'purchases_terms_are_possible'],
    'a purchase of a membership with private credits' => ['purchases', ['sale_key' => null, 'product_type' => 'membership', 'valid_days' => null, 'credit_kind' => 'private'], 'purchases_terms_are_possible'],
    'a purchase of an unknown type' => ['purchases', ['sale_key' => null, 'product_type' => 'voucher'], 'purchases_terms_are_possible'],
    'a purchase without credits' => ['purchases', ['sale_key' => null, 'credits' => 0], 'purchases_terms_are_possible'],
    'a purchase with a price below zero' => ['purchases', ['sale_key' => null, 'price_rupiah' => -1], 'purchases_terms_are_possible'],
    'a price below zero' => ['products', ['price_rupiah' => -1], 'products_terms_are_possible'],
    'more tax than the total' => ['invoices', ['number' => 'X', 'tax_rupiah' => 2_250_001], 'invoices_amounts_are_possible'],
]);

test('the database refuses credits that end before they start', function () {
    expect(fn () => DB::transaction(fn () => CreditBatchFactory::new()->createOne([
        'first_valid_on' => '2027-03-02', 'last_valid_on' => '2027-03-01',
    ])))->toThrow(QueryException::class, 'credit_batches_days_are_in_order');
});
