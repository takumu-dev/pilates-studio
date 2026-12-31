<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\LocalDay;
use App\Support\Rupiah;

final readonly class InvoiceData
{
    /**
     * @param  int  $locationId  the location of the sale
     * @param  Rupiah  $total  with the tax
     * @param  ProductDetails  $product  the terms from the time of the sale
     * @param  LocalDay|null  $paidOn  null when the invoice is open
     * @param  LocalDay|null  $lastValidOn  null when the invoice is open. The payment day is the first valid day.
     */
    public function __construct(
        public int $id,
        public string $number,
        public int $memberId,
        public int $locationId,
        public LocalDay $issuedOn,
        public Rupiah $total,
        public string $taxName,
        public int $taxRatePercent,
        public Rupiah $tax,
        public ProductDetails $product,
        public ?LocalDay $paidOn,
        public ?LocalDay $lastValidOn,
    ) {}
}
