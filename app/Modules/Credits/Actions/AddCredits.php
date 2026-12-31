<?php

declare(strict_types=1);

namespace App\Modules\Credits\Actions;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Models\CreditBatch;
use App\Modules\Credits\Models\CreditEntry;
use App\Support\LocalDay;
use Illuminate\Support\Facades\DB;

/**
 * Adds one batch: all its credits have the same purchase and the same valid days. Only Sales calls
 * this, when an invoice is paid.
 */
final readonly class AddCredits
{
    /**
     * @param  int|null  $userId  null when the application adds the credits
     */
    public function handle(
        int $purchaseId,
        CreditKind $kind,
        int $credits,
        LocalDay $firstValidOn,
        LocalDay $lastValidOn,
        ?int $userId,
    ): void {
        DB::transaction(function () use ($purchaseId, $kind, $credits, $firstValidOn, $lastValidOn, $userId): void {
            $batch = CreditBatch::query()->create([
                'purchase_id' => $purchaseId,
                'kind' => $kind,
                'first_valid_on' => (string) $firstValidOn,
                'last_valid_on' => (string) $lastValidOn,
            ]);
            CreditEntry::query()->create([
                'credit_batch_id' => $batch->id,
                'type' => CreditEntryType::Added,
                'amount' => $credits,
                'made_by_id' => $userId,
            ]);
        });
    }
}
