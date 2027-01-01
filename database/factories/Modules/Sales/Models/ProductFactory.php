<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sales\Models;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Sales\Data\ProductType;
use App\Modules\Sales\Models\Product;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    #[\Override]
    protected $model = Product::class;

    /**
     * @return array<model-property<Product>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'name' => '10 Kelas',
            'type' => ProductType::Package,
            'credit_kind' => CreditKind::Group,
            'credits' => 10,
            'valid_days' => 60,
            'price_rupiah' => Rupiah::fromInt(2_250_000),
            'is_on_sale' => true,
        ];
    }

    public function membership(): static
    {
        return $this->state([
            'name' => '8 Kelas',
            'type' => ProductType::Membership,
            'credits' => 8,
            'valid_days' => null,
            'price_rupiah' => Rupiah::fromInt(1_600_000),
        ]);
    }

    public function validAt(int ...$locationIds): static
    {
        return $this->afterCreating(function (Product $product) use ($locationIds): void {
            foreach ($locationIds as $locationId) {
                $product->locations()->create(['location_id' => $locationId]);
            }
        });
    }
}
