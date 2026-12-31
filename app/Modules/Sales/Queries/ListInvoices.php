<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Data\InvoiceData;
use App\Modules\Sales\Models\Invoice;

/**
 * The invoices of some locations, with the newest first.
 */
final readonly class ListInvoices
{
    public const int PAGE_SIZE = 50;

    /**
     * @param  list<int>  $locationIds
     * @param  int|null  $before  only the invoices that are older than this one
     * @return list<InvoiceData> one more than a page when there are older invoices
     */
    public function get(array $locationIds, ?int $before = null): array
    {
        return array_values(Invoice::query()
            ->with('purchase.locations')
            ->whereIn('location_id', $locationIds)
            ->when($before !== null, fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')
            ->limit(self::PAGE_SIZE + 1)
            ->get()
            ->map(fn (Invoice $invoice): InvoiceData => $invoice->toData())
            ->all());
    }
}
