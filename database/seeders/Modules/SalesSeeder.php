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
use App\Modules\Sales\Data\ProductType;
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
        $opening = new ProductDetails('Paket Pembukaan', ProductType::Package, CreditKind::Group, 5, 30, Rupiah::fromInt(950_000), [$kemang]);
        $package = new ProductDetails('10 Kelas', ProductType::Package, CreditKind::Group, 10, 60, Rupiah::fromInt(2_250_000), [$kemang]);

        $membership = new ProductDetails('8 Kelas', ProductType::Membership, CreditKind::Group, 8, null, Rupiah::fromInt(1_600_000), [$kemang, $dago]);

        foreach ([
            $membership,
            new ProductDetails('12 Kelas', ProductType::Membership, CreditKind::Group, 12, null, Rupiah::fromInt(2_160_000), [$kemang, $dago]),
            $opening,
            new ProductDetails('1 Kelas', ProductType::Package, CreditKind::Group, 1, 30, Rupiah::fromInt(250_000), [$kemang, $dago]),
            $package,
            new ProductDetails('1 Sesi Privat', ProductType::Package, CreditKind::Private, 1, 30, Rupiah::fromInt(750_000), [$kemang, $dago]),
            new ProductDetails('5 Sesi Privat', ProductType::Package, CreditKind::Private, 5, 90, Rupiah::fromInt(3_250_000), [$kemang, $dago]),
        ] as $product) {
            $saveProduct->handle($owner, null, $product);
        }

        [$openingId, $packageId, $membershipId] = array_map(fn (ProductDetails $details): int => array_find(
            resolve(ListProducts::class)->get(),
            fn (ProductData $product): bool => $product->details->name === $details->name,
        )->id ?? 0, [$opening, $package, $membership]);

        $members = User::factory()->count(5)->create()->map(fn (User $member): int => $member->id);

        foreach ([$this->personId('test'), ...$members] as $memberId) {
            $sellProduct->handle($this->personId('rani'), $memberId, $openingId, $kemang, $opening->fingerprint(), Str::uuid()->toString());
        }

        // This member has bookings in the demo data.
        $sellProduct->handle($this->personId('rani'), $this->personId('sri.dewi'), $packageId, $kemang, $package->fingerprint(), Str::uuid()->toString());

        $maya = User::factory()->createOne(['name' => 'Maya Putri', 'email' => 'maya@example.com', 'home_location_id' => $kemang]);
        $sellProduct->handle($this->personId('rani'), $maya->id, $membershipId, $kemang, $membership->fingerprint(), Str::uuid()->toString());

        $setProductSale->handle($owner, $openingId, isOnSale: false);
    }

    private function personId(string $name): int
    {
        return User::query()->where('email', "{$name}@example.com")->sole()->id;
    }
}
