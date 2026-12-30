<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Credits\Models;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Models\CreditEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditEntry>
 */
final class CreditEntryFactory extends Factory
{
    #[\Override]
    protected $model = CreditEntry::class;

    /**
     * @return array<model-property<CreditEntry>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'credit_batch_id' => CreditBatchFactory::new(),
            'type' => CreditEntryType::Added,
            'amount' => 1,
        ];
    }
}
