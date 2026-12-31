<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Payments\Actions\RecordPayment;
use App\Modules\Payments\Data\PaymentMethod;
use App\Modules\People\Data\Role;
use App\Support\Refusal;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Sales\Models\InvoiceFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang', 'address' => 'Jalan Contoh 1', 'invoice_code' => 'KMG'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago', 'invoice_code' => 'DGO'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne(['name' => 'Rani Wijaya']);
    $this->dewi = User::factory()->createOne(['name' => 'Dewi Anggraini']);
    $this->package = ProductFactory::new()->validAt($this->kemang)->createOne();
});

/**
 * @return int the number of the new invoice in the database
 */
function invoiceAt(int $locationId, User $member): int
{
    $response = test()->actingAs(test()->owner)->post("/sales/new/{$member->id}", [
        'product' => test()->package->id, 'location' => $locationId, 'terms' => test()->package->toDetails()->fingerprint(), 'sale_key' => Str::uuid()->toString(),
    ]);

    return (int) Str::afterLast($response->headers->get('Location'), '/');
}

test('a member opens each own invoice', function () {
    $first = invoiceAt($this->kemang, $this->dewi);
    $second = invoiceAt($this->dago, $this->dewi);
    invoiceAt($this->kemang, User::factory()->createOne());

    $list = $this->actingAs($this->dewi)->get('/invoices')->assertOk()->inertiaProps('invoices');
    expect(array_column($list, 'id'))->toBe([$second, $first]);

    $this->get("/invoices/{$first}")->assertInertia(fn (Page $page) => $page
        ->component('sales/Invoice')
        ->where('invoice.number', 'KMG-2026-0001')
        ->where('invoice.total', 2_250_000)
        ->where('invoice.taxName', 'PBJT')
        ->where('invoice.taxRatePercent', 10)
        ->where('invoice.tax', 204_545)
        ->where('member', 'Dewi Anggraini')
        ->where('location', ['name' => 'Kemang', 'address' => 'Jalan Contoh 1', 'timeZone' => 'Asia/Jakarta'])
        ->where('payments.0.amount', 2_250_000)
        ->where('payments.0.method', 'front_desk')
        ->where('payments.0.receivedOn', '2026-12-30')
        // A member does not see who works at the front desk.
        ->where('payments.0.recordedBy', null)
        ->where('isStaff', false));
});

test('a member cannot open the invoice of a different member', function () {
    $invoice = invoiceAt($this->kemang, User::factory()->createOne());

    $this->actingAs($this->dewi)->get("/invoices/{$invoice}")->assertNotFound();
    $this->get('/invoices/999999')->assertNotFound();
});

test('managers and front desk users see invoices and payments only for the own locations', function (Role $role) {
    $kemang = invoiceAt($this->kemang, $this->dewi);
    $dago = invoiceAt($this->dago, $this->dewi);
    $this->actingAs(User::factory()->withRoles($role, $this->kemang)->withTwoFactor()->createOne());

    expect(array_column($this->get('/sales')->inertiaProps('invoices'), 'id'))->toBe([$kemang])
        ->and(array_column($this->get("/members/{$this->dewi->id}")->inertiaProps('invoices'), 'id'))->toBe([$kemang]);
    expect($this->get("/invoices/{$kemang}")->inertiaProps('payments.0.recordedBy'))->toBe('Larasati Hadi');
    $this->get("/sales/{$kemang}")->assertOk();
    $this->get("/invoices/{$dago}")->assertNotFound();
    $this->get("/sales/{$dago}")->assertNotFound();
})->with([Role::Manager, Role::FrontDesk]);

test('an owner sees the invoices of all locations, with the names of the members', function () {
    $kemang = invoiceAt($this->kemang, $this->dewi);
    $dago = invoiceAt($this->dago, $this->dewi);

    $page = $this->actingAs($this->owner)->get('/sales');
    expect(array_column($page->inertiaProps('invoices'), 'id'))->toBe([$dago, $kemang])
        ->and($page->inertiaProps('members'))->toBe([$this->dewi->id => 'Dewi Anggraini']);

    // The page of a member has only the invoices of this member.
    invoiceAt($this->kemang, User::factory()->createOne());
    expect(array_column($this->get("/members/{$this->dewi->id}")->inertiaProps('invoices'), 'id'))->toBe([$dago, $kemang]);
});

test('an instructor cannot open the invoice of a member', function () {
    $invoice = invoiceAt($this->kemang, $this->dewi);

    $this->actingAs(User::factory()->withRoles(Role::Instructor, $this->kemang)->createOne())
        ->get("/invoices/{$invoice}")->assertNotFound();
});

test('the list of the invoices has pages', function () {
    foreach (range(1, 51) as $number) {
        invoiceAt($this->kemang, $this->dewi);
    }

    $page = $this->actingAs($this->rani)->get('/sales');
    expect($page->inertiaProps('invoices'))->toHaveCount(50);

    $second = $this->get('/sales?before='.$page->inertiaProps('older'));
    expect(array_column($second->inertiaProps('invoices'), 'number'))->toBe(['KMG-2026-0001'])
        ->and($second->inertiaProps('older'))->toBeNull();
});

// No page can send a second payment at this time, so this test calls the public action.
test('an invoice that is paid does not take a second payment', function () {
    $invoice = invoiceAt($this->kemang, $this->dewi);

    expect(fn () => resolve(RecordPayment::class)->handle($this->rani->id, $invoice, PaymentMethod::FrontDesk))
        ->toThrow(Refusal::class);

    expect($this->actingAs($this->rani)->get("/invoices/{$invoice}")->inertiaProps('payments'))->toHaveCount(1)
        ->and($this->actingAs($this->dewi)->get(route('bookings.create', SessionFactory::new()->createOne()->id))->inertiaProps('credits'))->toBe(10);
});

// No page records a payment of an open invoice at this time, so this test calls the public action.
test('staff record payments only for the own locations', function () {
    $invoice = InvoiceFactory::new()->createOne(['location_id' => $this->dago])->id;

    expect(fn () => resolve(RecordPayment::class)->handle($this->rani->id, $invoice, PaymentMethod::FrontDesk))
        ->toThrow(Refusal::class);
    expect($this->actingAs($this->owner)->get("/invoices/{$invoice}")->inertiaProps('payments'))->toBe([]);
});
