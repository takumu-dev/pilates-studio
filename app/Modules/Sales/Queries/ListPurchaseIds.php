<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Models\Purchase;

final readonly class ListPurchaseIds
{
    /**
     * @return list<int>
     */
    public function get(int $memberId): array
    {
        return array_values(Purchase::query()
            ->where('member_id', $memberId)
            ->get()
            ->map(fn (Purchase $purchase): int => $purchase->id)
            ->all());
    }
}
