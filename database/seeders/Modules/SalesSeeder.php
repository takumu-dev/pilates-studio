<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Actions\SaveProduct;
use App\Modules\Sales\Actions\SellProduct;
use App\Modules\Sales\Actions\SetProductSale;
use App\Modules\Sales\Data\ProductData;
use App\Modules\Sales\Data\ProductDetails;
use App\Modules\Sales\Queries\ListProducts;
use App\Support\Refusal;
use App\Support\Rupiah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The names and the prices are examples.
 */
final class SalesSeeder extends Seeder
{
    /**
     * @throws Refusal
     */
    public function run(SaveProduct $saveProduct, SellProduct $sellProduct, SetProductSale $setProductSale): void
    {
        $this->callOnce([PlacesSeeder::class, PeopleSeeder::class]);

        [$kemang, $dago] = array_column(resolve(ListLocations::class)->get(), 'id');
        $owner = $this->personId('larasati');
        $opening = new ProductDetails('Paket Pembukaan', CreditKind::Group, 5, 30, Rupiah::fromInt(950_000), [$kemang]);

        foreach ([
            $opening,
            new ProductDetails('1 Kelas', CreditKind::Group, 1, 30, Rupiah::fromInt(250_000), [$kemang, $dago]),
            new ProductDetails('10 Kelas', CreditKind::Group, 10, 60, Rupiah::fromInt(2_250_000), [$kemang]),
            new ProductDetails('1 Sesi Privat', CreditKind::Private, 1, 30, Rupiah::fromInt(750_000), [$kemang, $dago]),
            new ProductDetails('5 Sesi Privat', CreditKind::Private, 5, 90, Rupiah::fromInt(3_250_000), [$kemang, $dago]),
        ] as $product) {
            $saveProduct->handle($owner, null, $product);
        }

        $openingId = array_find(
            resolve(ListProducts::class)->get(),
            fn (ProductData $product): bool => $product->details->name === $opening->name,
        )->id ?? 0;

        $members = User::factory()->count(5)->create()->map(fn (User $member): int => $member->id);

        foreach ([$this->personId('test'), ...$members] as $memberId) {
            $sellProduct->handle($this->personId('rani'), $memberId, $openingId, $kemang, $opening->fingerprint(), Str::uuid()->toString());
        }

        $setProductSale->handle($owner, $openingId, isOnSale: false);

        // These members have no package yet.
        User::factory()->unverified()->createOne([
            'name' => 'Sari Utami', 'email' => 'sari@example.com', 'phone' => '0812 5550 0190',
        ]);
        User::factory()->createOne([
            'name' => 'Dewi Anggraini', 'email' => 'dewi@example.com', 'phone' => '0812 5550 0191',
        ]);
    }

    private function personId(string $name): int
    {
        return User::query()->where('email', "{$name}@example.com")->sole()->id;
    }
}
