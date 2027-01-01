<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Sales\Data\ProductDetails;
use App\Modules\Sales\Data\ProductType;
use App\Support\Rupiah;
use App\Support\RupiahCast;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A purchase has a copy of the terms of the product. A later change of the product does not change it.
 *
 * @property int $id
 * @property int $member_id
 * @property int $product_id
 * @property int $location_id the location of the sale
 * @property string $product_name
 * @property ProductType $product_type
 * @property CreditKind $credit_kind
 * @property int $credits
 * @property int|null $valid_days
 * @property Rupiah $price_rupiah
 * @property string|null $sale_key
 * @property-read Collection<int, PurchaseLocation> $locations
 */
#[Fillable([
    'member_id', 'product_id', 'location_id', 'product_name', 'product_type', 'credit_kind', 'credits', 'valid_days', 'price_rupiah',
    'sale_key',
])]
final class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /**
     * @return HasMany<PurchaseLocation, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(PurchaseLocation::class)->orderBy('location_id');
    }

    public function toDetails(): ProductDetails
    {
        return new ProductDetails(
            $this->product_name,
            $this->product_type,
            $this->credit_kind,
            $this->credits,
            $this->valid_days,
            $this->price_rupiah,
            array_values($this->locations->map(fn (PurchaseLocation $valid): int => $valid->location_id)->all()),
        );
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'credit_kind' => CreditKind::class,
            'price_rupiah' => RupiahCast::class,
        ];
    }
}
