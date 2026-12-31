<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\LocalDay;
use App\Support\Rupiah;

/**
 * A product as a sale of today at one location.
 */
final readonly class SaleOffer
{
    /**
     * @param  string  $terms  the fingerprint of the product
     */
    public function __construct(
        public ProductData $product,
        public Rupiah $tax,
        public LocalDay $firstValidOn,
        public LocalDay $lastValidOn,
        public string $terms,
    ) {}
}
