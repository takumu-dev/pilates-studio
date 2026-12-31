<?php

declare(strict_types=1);

namespace App\Modules\Sales\Invoices;

use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Sales\Models\Invoice;
use App\Modules\Sales\Models\InvoiceCounter;
use App\Modules\Sales\Models\Purchase;

/**
 * Makes an open invoice for the price of a purchase. Call it inside the transaction of the sale: when
 * the sale fails, its number is free again, and the numbers of the location have no gap.
 */
final readonly class IssueInvoice
{
    public function __construct(
        private FindLocation $findLocation,
        private FindLocalDay $findLocalDay,
    ) {}

    public function handle(Purchase $purchase): Invoice
    {
        $location = $this->findLocation->get($purchase->location_id);
        $today = $this->findLocalDay->get($purchase->location_id);
        $year = (int) substr((string) $today, 0, 4);
        $number = $this->nextNumber($purchase->location_id, $year);

        return Invoice::query()->create([
            'purchase_id' => $purchase->id,
            'location_id' => $purchase->location_id,
            'number' => sprintf('%s-%d-%04d', $location->invoiceCode, $year, $number),
            'issued_on' => (string) $today,
            'total_rupiah' => $purchase->price_rupiah,
            'tax_name' => $location->taxName,
            'tax_rate_percent' => $location->taxRatePercent,
            'tax_rupiah' => $purchase->price_rupiah->includedTax($location->taxRatePercent),
        ]);
    }

    /**
     * A different sale at the same location waits here until the transaction of this sale is complete.
     */
    private function nextNumber(int $locationId, int $year): int
    {
        $key = ['location_id' => $locationId, 'year' => $year];
        InvoiceCounter::query()->insertOrIgnore([...$key, 'last_number' => 0]);

        $counter = InvoiceCounter::query()->where($key)->lockForUpdate()->sole();
        $counter->last_number++;
        $counter->save();

        return $counter->last_number;
    }
}
