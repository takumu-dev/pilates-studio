<?php

declare(strict_types=1);

namespace App\Modules\Credits\Actions;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Models\CreditEntry;

/**
 * Gives a used credit back to its batch, so it keeps its last valid day. The database refuses a
 * second return of the same credit.
 */
final readonly class ReturnCredit
{
    /**
     * @param  int  $entryId  the number that UseCredit returned
     */
    public function handle(int $userId, int $entryId): void
    {
        CreditEntry::query()->create([
            'credit_batch_id' => CreditEntry::query()->findOrFail($entryId)->credit_batch_id,
            'type' => CreditEntryType::Returned,
            'amount' => 1,
            'made_by_id' => $userId,
            'returns_entry_id' => $entryId,
        ]);
    }
}
