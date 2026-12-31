<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Data\InvoiceData;
use App\Modules\Sales\Models\Invoice;

final readonly class FindInvoice
{
    public function get(int $invoiceId): InvoiceData
    {
        return Invoice::query()->with('purchase.locations')->findOrFail($invoiceId)->toData();
    }
}
