<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\Sales\Data\ProductDetails;
use App\Modules\Sales\Data\SaveProductRefusal;
use App\Modules\Sales\Models\Product;
use App\Modules\Sales\Models\ProductLocation;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Adds a product, or changes it. Old purchases keep their terms.
 */
final readonly class SaveProduct
{
    public function __construct(private RecordChange $recordChange) {}

    /**
     * @param  int|null  $productId  null for a new product
     *
     * @throws Refusal
     */
    public function handle(int $userId, ?int $productId, ProductDetails $details): void
    {
        DB::transaction(function () use ($userId, $productId, $details): void {
            $product = $productId === null ? new Product : Product::query()->lockForUpdate()->findOrFail($productId);
            $old = $product->exists ? $product->toDetails() : null;

            // A membership renews with the terms that its product has on that day, so it stays a membership.
            if ($old !== null && $old->type !== $details->type) {
                throw new Refusal(SaveProductRefusal::TypeStays);
            }

            $product->fill([
                'name' => $details->name,
                'type' => $details->type,
                'credit_kind' => $details->creditKind,
                'credits' => $details->credits,
                'valid_days' => $details->validDays,
                'price_rupiah' => $details->price,
            ]);

            if (! $product->isDirty() && $old?->locationIds === $details->locationIds) {
                return;
            }

            $product->save();
            ProductLocation::query()->where('product_id', $product->id)->delete();
            $product->locations()->createMany(array_map(fn (int $id): array => ['location_id' => $id], $details->locationIds));

            $this->recordChange->handle(
                ChangeKind::Product,
                $userId,
                null,
                $old?->toArray() ?? [],
                $details->toArray(),
            );
        });
    }
}
