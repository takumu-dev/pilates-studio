<?php

declare(strict_types=1);

namespace App\Modules\Credits\Queries;

use App\Modules\Credits\Data\UsedCredit;
use App\Modules\Credits\Models\CreditBatch;
use App\Modules\Credits\Models\CreditEntry;
use App\Support\LocalDay;

final readonly class ListUsedCredits
{
    /**
     * @param  list<int>  $entryIds  the numbers that UseCredit returned
     * @return array<int, UsedCredit> the credit for each number of an entry
     */
    public function get(array $entryIds): array
    {
        $entries = CreditEntry::query()->findMany($entryIds);
        $batches = CreditBatch::query()->with('entries')->findMany($entries->pluck('credit_batch_id'))->keyBy('id');
        $credits = [];

        foreach ($entries as $entry) {
            $batch = $batches->findOrFail($entry->credit_batch_id);
            $credits[$entry->id] = new UsedCredit(
                $batch->kind,
                LocalDay::fromString($batch->last_valid_on),
                $batch->entries->reduce(fn (int $left, CreditEntry $entry): int => $left + $entry->amount, 0),
            );
        }

        return $credits;
    }
}
