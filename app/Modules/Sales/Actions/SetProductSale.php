<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\Sales\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Stops the sale of a product, or starts it again. Old purchases continue.
 */
final readonly class SetProductSale
{
    public function __construct(private RecordChange $recordChange) {}

    public function handle(int $userId, int $productId, bool $isOnSale): void
    {
        DB::transaction(function () use ($userId, $productId, $isOnSale): void {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if ($product->is_on_sale === $isOnSale) {
                return;
            }

            $product->update(['is_on_sale' => $isOnSale]);
            $this->recordChange->handle(
                ChangeKind::ProductSale,
                $userId,
                null,
                ['name' => $product->name, 'isOnSale' => ! $isOnSale],
                ['name' => $product->name, 'isOnSale' => $isOnSale],
            );
        });
    }
}
