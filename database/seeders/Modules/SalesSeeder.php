<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Database\Seeder;

final class SalesSeeder extends Seeder
{
    public function run(): void
    {
        PurchaseFactory::new()->createOne([
            'member_id' => User::query()->where('email', 'test@example.com')->firstOrFail()->id,
        ]);
        PurchaseFactory::new()->count(5)->create();
    }
}
