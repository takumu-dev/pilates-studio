<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\Purchase;

/**
 * Two requests cannot change the credits of one purchase at the same time when both start with this
 * lock. It stays until the end of the transaction of the caller.
 */
final readonly class LockPurchases
{
    /**
     * @return list<int> the numbers of the purchases of the member
     */
    public function handle(int $memberId): array
    {
        return array_values(Purchase::query()
            ->where('member_id', $memberId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->map(fn (Purchase $purchase): int => $purchase->id)
            ->all());
    }
}
