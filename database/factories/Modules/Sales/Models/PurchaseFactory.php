<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sales\Models;

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Sales\Data\ProductType;
use App\Modules\Sales\Models\Purchase;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
final class PurchaseFactory extends Factory
{
    #[\Override]
    protected $model = Purchase::class;

    /**
     * @return array<model-property<Purchase>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'member_id' => User::factory(),
            'product_id' => ProductFactory::new(),
            'location_id' => LocationFactory::new(),
            'product_name' => '10 Kelas',
            'product_type' => ProductType::Package,
            'credit_kind' => CreditKind::Group,
            'credits' => 10,
            'valid_days' => 60,
            'price_rupiah' => Rupiah::fromInt(2_250_000),
        ];
    }

    public function validAt(int ...$locationIds): static
    {
        return $this->afterCreating(function (Purchase $purchase) use ($locationIds): void {
            foreach ($locationIds as $locationId) {
                $purchase->locations()->create(['location_id' => $locationId]);
            }
        });
    }
}
