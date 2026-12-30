<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\Sales\Queries\ListPurchaseIds;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Illuminate\Database\Seeder;

final class CreditsSeeder extends Seeder
{
    public function run(): void
    {
        $this->callOnce(SalesSeeder::class);

        foreach (User::query()->get() as $user) {
            foreach (resolve(ListPurchaseIds::class)->get($user->id) as $purchaseId) {
                CreditEntryFactory::new()->createOne([
                    'credit_batch_id' => CreditBatchFactory::new()->createOne(['purchase_id' => $purchaseId])->id,
                    'amount' => 5,
                ]);
            }
        }
    }
}
