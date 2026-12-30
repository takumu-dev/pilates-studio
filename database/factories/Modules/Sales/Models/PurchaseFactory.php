<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sales\Models;

use App\Models\User;
use App\Modules\Sales\Models\Purchase;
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
        ];
    }
}
