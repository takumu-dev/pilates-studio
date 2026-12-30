<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

pest()->extend(TestCase::class)->in('Architecture');

function addCredits(User $member, int $credits, CreditKind $kind = CreditKind::Group): void
{
    $purchase = PurchaseFactory::new()->createOne(['member_id' => $member->id]);
    $batch = CreditBatchFactory::new()->createOne(['purchase_id' => $purchase->id, 'kind' => $kind]);
    CreditEntryFactory::new()->create(['credit_batch_id' => $batch->id, 'amount' => $credits + 1]);
    CreditEntryFactory::new()->create([
        'credit_batch_id' => $batch->id,
        'type' => CreditEntryType::Used,
        'amount' => -1,
    ]);
}

function memberWithCredits(int $credits, CreditKind $kind = CreditKind::Group): User
{
    $member = User::factory()->createOne();
    addCredits($member, $credits, $kind);

    return $member;
}
