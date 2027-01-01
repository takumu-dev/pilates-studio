<?php

declare(strict_types=1);

namespace App\Modules\Credits\Queries;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\MemberCredits;
use App\Modules\Credits\Models\CreditBatch;
use App\Modules\Places\Data\TimeZone;
use App\Modules\Sales\Queries\ListPurchases;
use App\Support\LocalDay;
use Carbon\CarbonImmutable;

/**
 * The credits that did not expire, with the first that expire at the top.
 */
final readonly class ListMemberCredits
{
    public function __construct(private ListPurchases $listPurchases) {}

    /**
     * @param  list<int>  $memberIds
     * @return array<int, list<MemberCredits>> the credits for each number of a member
     */
    public function get(array $memberIds): array
    {
        $purchases = $this->listPurchases->get($memberIds);
        // The day is over last in the western time zone.
        $today = CarbonImmutable::now(TimeZone::Western->value)->format('Y-m-d');
        $batches = CreditBatch::query()
            ->with('entries')
            ->whereIn('purchase_id', array_keys($purchases))
            ->where('last_valid_on', '>=', $today)
            ->orderBy('last_valid_on')
            ->orderBy('purchase_id')
            ->orderBy('id')
            ->get();
        $credits = array_fill_keys($memberIds, []);

        foreach ($batches as $batch) {
            $purchase = $purchases[$batch->purchase_id];
            $added = 0;
            $left = 0;

            foreach ($batch->entries as $entry) {
                $added += $entry->type === CreditEntryType::Added ? $entry->amount : 0;
                $left += $entry->amount;
            }

            $credits[$purchase->memberId][] = new MemberCredits(
                $batch->id,
                $purchase->product->name,
                $purchase->product->type,
                $batch->kind,
                $purchase->product->locationIds,
                $added,
                $left,
                LocalDay::fromString($batch->first_valid_on),
                LocalDay::fromString($batch->last_valid_on),
            );
        }

        return $credits;
    }
}
