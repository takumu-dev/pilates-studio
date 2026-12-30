<?php

declare(strict_types=1);

namespace App\Modules\Credits\Queries;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Models\CreditEntry;
use App\Modules\Sales\Queries\ListPurchaseIds;

final readonly class CountCredits
{
    public function __construct(private ListPurchaseIds $listPurchaseIds) {}

    public function get(int $memberId, CreditKind $kind): int
    {
        return (int) CreditEntry::query()
            ->ofPurchases($this->listPurchaseIds->get($memberId), $kind)
            ->sum('amount');
    }
}
