<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

final readonly class ProductData
{
    public function __construct(
        public int $id,
        public ProductDetails $details,
        public bool $isOnSale,
    ) {}
}
