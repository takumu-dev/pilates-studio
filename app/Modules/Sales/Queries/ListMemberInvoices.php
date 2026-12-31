<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Data\InvoiceData;
use App\Modules\Sales\Models\Invoice;
use App\Modules\Sales\Models\Purchase;

/**
 * All invoices of a member, with the newest first.
 */
final readonly class ListMemberInvoices
{
    /**
     * @return list<InvoiceData>
     */
    public function get(int $memberId): array
    {
        return array_values(Invoice::query()
            ->with('purchase.locations')
            ->whereIn('purchase_id', Purchase::query()->select('id')->where('member_id', $memberId))
            ->orderByDesc('id')
            ->get()
            ->map(fn (Invoice $invoice): InvoiceData => $invoice->toData())
            ->all());
    }
}
