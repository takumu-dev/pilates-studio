<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sales\Models;

use App\Modules\Sales\Models\Invoice;
use App\Support\Rupiah;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
final class InvoiceFactory extends Factory
{
    #[\Override]
    protected $model = Invoice::class;

    /**
     * @return array<model-property<Invoice>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'purchase_id' => PurchaseFactory::new(),
            'location_id' => LocationFactory::new(),
            'number' => fake()->unique()->bothify('????-2027-####'),
            'issued_on' => '2027-01-02',
            'total_rupiah' => Rupiah::fromInt(2_250_000),
            'tax_name' => 'PBJT',
            'tax_rate_percent' => 10,
            'tax_rupiah' => Rupiah::fromInt(204_545),
        ];
    }
}
