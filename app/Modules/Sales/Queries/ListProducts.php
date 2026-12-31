<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Sales\Data\ProductData;
use App\Modules\Sales\Models\Product;

/**
 * All products, with the stopped ones at the end.
 */
final readonly class ListProducts
{
    /**
     * @return list<ProductData>
     */
    public function get(): array
    {
        return array_values(Product::query()
            ->with('locations')
            ->orderByDesc('is_on_sale')
            ->orderBy('credit_kind')
            ->orderBy('credits')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product): ProductData => $product->toData())
            ->all());
    }
}
