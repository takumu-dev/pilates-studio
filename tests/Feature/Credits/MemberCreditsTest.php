<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\People\Data\Role;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-12-30 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->rani = User::factory()->withRoles(Role::FrontDesk, $this->kemang)->createOne();
    $this->dewi = User::factory()->createOne(['name' => 'Dewi Anggraini']);
    $this->classes = ProductFactory::new()->validAt($this->kemang)->createOne();
    $this->private = ProductFactory::new()->validAt($this->kemang, $this->dago)->createOne([
        'name' => '5 Sesi Privat', 'credit_kind' => CreditKind::Private, 'credits' => 5, 'valid_days' => 30,
        'price_rupiah' => Rupiah::fromInt(3_250_000),
    ]);
});

function buy($product, ?User $member = null, ?int $location = null): void
{
    $member ??= test()->dewi;
    $seller = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();

    test()->actingAs($seller)->post("/sales/new/{$member->id}", [
        'product' => $product->id,
        'location' => $location ?? test()->kemang,
        'terms' => $product->toDetails()->fingerprint(),
        'sale_key' => Str::uuid()->toString(),
    ])->assertRedirectContains('/sales/');
}

/**
 * @return list<array<string, mixed>> the credits that the front desk sees on the page of Dewi
 */
function creditsOnPage(): array
{
    return test()->actingAs(test()->rani)->get('/members/'.test()->dewi->id)->assertOk()->inertiaProps('credits');
}

test('the page of a member shows the credits of each purchase, and the first that expire are at the top', function () {
    buy($this->classes);
    buy($this->private);
    buy($this->classes, User::factory()->createOne());

    [$private, $classes] = creditsOnPage();
    expect(creditsOnPage())->toHaveCount(2)
        ->and($private)->toMatchArray([
            'name' => '5 Sesi Privat', 'kind' => 'private', 'locationIds' => [$this->kemang, $this->dago],
            'added' => 5, 'left' => 5, 'lastValidOn' => '2027-01-28',
        ])
        ->and($classes)->toMatchArray([
            'name' => '10 Kelas', 'kind' => 'group', 'locationIds' => [$this->kemang],
            'added' => 10, 'left' => 10, 'lastValidOn' => '2027-02-27',
        ]);
});

test('a used credit is not in the rest, and the number of the bought credits stays', function () {
    // This member bought 5 credits and used 1.
    addCredits($this->dewi, 4);

    expect(creditsOnPage()[0])->toMatchArray(['added' => 5, 'left' => 4]);
});

test('the front desk sees the credits from a sale at a different location, but not the price', function () {
    buy($this->private, location: $this->dago);

    $page = $this->actingAs($this->rani)->get("/members/{$this->dewi->id}");

    expect($page->inertiaProps('credits.0.left'))->toBe(5)
        ->and($page->inertiaProps('invoices'))->toBe([])
        ->and($page->getContent())->not->toContain('3250000');
});

test('credits stay on the page until their last day is over in all time zones', function (string $time, int $count) {
    buy($this->private);
    $this->travelTo($time);

    expect(creditsOnPage())->toHaveCount($count);
})->with([
    'last minute in Jakarta' => ['2027-01-28 16:59:00', 1],
    'midnight in Jakarta' => ['2027-01-28 17:00:00', 0],
]);

test('the list of the members has the credits of each member', function () {
    $sari = User::factory()->createOne(['name' => 'Sari Utami']);
    buy($this->classes);
    buy($this->private);
    buy($this->private);

    $credits = $this->actingAs($this->rani)->get('/members')->inertiaProps('credits');

    expect(array_column($credits[$this->dewi->id], 'left'))->toBe([5, 5, 10])
        ->and($credits[$sari->id])->toBe([])
        // Only the members of the page have credits in the answer.
        ->and(array_keys($this->get('/members?search=sari+utami')->inertiaProps('credits')))->toBe([$sari->id]);
});
