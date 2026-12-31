<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Data\PurchaseData;
use App\Modules\Sales\Models\Purchase;

final readonly class ListPurchases
{
    /**
     * @param  list<int>  $memberIds
     * @return array<int, PurchaseData> the purchase for each number of a purchase
     */
    public function get(array $memberIds): array
    {
        $purchases = [];

        foreach (Purchase::query()->with('locations')->whereIn('member_id', $memberIds)->get() as $purchase) {
            $purchases[$purchase->id] = new PurchaseData($purchase->id, $purchase->member_id, $purchase->toDetails());
        }

        return $purchases;
    }
}
