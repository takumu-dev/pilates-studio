<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

final readonly class PurchaseData
{
    /**
     * @param  ProductDetails  $product  the terms from the time of the sale
     */
    public function __construct(
        public int $id,
        public int $memberId,
        public ProductDetails $product,
    ) {}
}
