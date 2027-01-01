<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->form = [
        'type' => 'package', 'name' => '10 Sesi', 'credit_kind' => 'private', 'credits' => 10, 'valid_days' => 120, 'price' => 6_000_000,
        'locations' => [$this->dago, $this->kemang],
    ];
    $this->actingAs($this->owner);
});

test('an owner adds a package with its terms', function () {
    $this->post('/products', $this->form)->assertRedirect('/products')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Produk ditambahkan dan mulai dijual.']);

    $products = $this->get('/products')->inertiaProps('products');
    expect($products)->toHaveCount(1)
        ->and($products[0]['isOnSale'])->toBeTrue()
        ->and($products[0]['details'])->toBe([
            'name' => '10 Sesi',
            'type' => 'package',
            'creditKind' => 'private',
            'credits' => 10,
            'validDays' => 120,
            'price' => 6_000_000,
            'locationIds' => [$this->kemang, $this->dago],
        ]);
});

test('the history has each change of a product', function () {
    $this->post('/products', $this->form);
    $id = $this->get('/products')->inertiaProps('products.0.id');
    $this->put("/products/{$id}", [...$this->form, 'price' => 6_500_000]);
    // The same form again, a different order of the locations, and a second stop are not changes.
    $this->put("/products/{$id}", [...$this->form, 'price' => 6_500_000, 'locations' => [$this->kemang, $this->dago]]);
    $this->put("/products/{$id}", [...$this->form, 'price' => 6_500_000, 'locations' => [$this->kemang]]);
    $this->delete("/products/{$id}/sale");
    $this->delete("/products/{$id}/sale");
    $this->put("/products/{$id}/sale");

    $changes = $this->get('/history')->inertiaProps('changes');
    expect(array_column($changes, 'kind'))->toBe(['product_sale', 'product_sale', 'product', 'product', 'product'])
        ->and($changes[0]['newValue'])->toEqual(['name' => '10 Sesi', 'isOnSale' => true])
        ->and($changes[1]['newValue'])->toEqual(['name' => '10 Sesi', 'isOnSale' => false])
        ->and($changes[2]['newValue']['locationIds'])->toBe([$this->kemang])
        ->and($changes[3]['oldValue']['price'])->toBe(6_000_000)
        ->and($changes[3]['newValue']['price'])->toBe(6_500_000)
        ->and($changes[4]['oldValue'])->toBe([])
        ->and($changes[4]['changedBy'])->toBe('Larasati Hadi');
});

test('a wrong form saves no product', function (string $field, mixed $value) {
    $this->post('/products', [...$this->form, $field => $value])->assertSessionHasErrors($field);
    expect($this->get('/products')->inertiaProps('products'))->toBe([]);
})->with([
    'no type' => ['type', null],
    'an unknown type' => ['type', 'voucher'],
    'no name' => ['name', ''],
    'an unknown kind of credit' => ['credit_kind', 'gold'],
    'no credits' => ['credits', 0],
    'half a credit' => ['credits', 1.5],
    'no valid days' => ['valid_days', 0],
    'no price' => ['price', 0],
    'a price that is not a number' => ['price', 'Rp6.000.000'],
    'no location' => ['locations', []],
]);

test('a location that does not exist is refused', function () {
    $this->post('/products', [...$this->form, 'locations' => [999_999]])->assertSessionHasErrors('locations.0');
});

test('a product that does not exist is not found', function () {
    $this->get('/products/999999')->assertNotFound();
    $this->put('/products/999999', $this->form)->assertNotFound();
    $this->put('/products/999999/sale')->assertNotFound();
    $this->delete('/products/999999/sale')->assertNotFound();
});

test('the stopped products are at the end of the list', function () {
    ProductFactory::new()->createOne(['name' => 'Paket Pembukaan', 'credits' => 1, 'is_on_sale' => false]);
    ProductFactory::new()->createOne(['name' => '10 Kelas']);

    expect(array_column(array_column($this->get('/products')->inertiaProps('products'), 'details'), 'name'))
        ->toBe(['10 Kelas', 'Paket Pembukaan']);
});
