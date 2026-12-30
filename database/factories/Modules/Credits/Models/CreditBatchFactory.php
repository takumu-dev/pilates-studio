<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Credits\Models;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Models\CreditBatch;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditBatch>
 */
final class CreditBatchFactory extends Factory
{
    #[\Override]
    protected $model = CreditBatch::class;

    /**
     * @return array<model-property<CreditBatch>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'purchase_id' => PurchaseFactory::new(),
            'kind' => CreditKind::Group,
            'first_valid_on' => now()->subDay()->toDateString(),
            'last_valid_on' => now()->addDays(28)->toDateString(),
        ];
    }
}
