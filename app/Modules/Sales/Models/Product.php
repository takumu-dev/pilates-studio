<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Sales\Data\ProductData;
use App\Modules\Sales\Data\ProductDetails;
use App\Modules\Sales\Data\ProductType;
use App\Support\Rupiah;
use App\Support\RupiahCast;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property ProductType $type
 * @property CreditKind $credit_kind
 * @property int $credits
 * @property int|null $valid_days
 * @property Rupiah $price_rupiah
 * @property bool $is_on_sale
 * @property-read Collection<int, ProductLocation> $locations
 */
#[Fillable(['name', 'type', 'credit_kind', 'credits', 'valid_days', 'price_rupiah', 'is_on_sale'])]
final class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return HasMany<ProductLocation, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(ProductLocation::class)->orderBy('location_id');
    }

    public function toData(): ProductData
    {
        return new ProductData($this->id, $this->toDetails(), $this->is_on_sale);
    }

    public function toDetails(): ProductDetails
    {
        return new ProductDetails(
            $this->name,
            $this->type,
            $this->credit_kind,
            $this->credits,
            $this->valid_days,
            $this->price_rupiah,
            array_values($this->locations->map(fn (ProductLocation $valid): int => $valid->location_id)->all()),
        );
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'credit_kind' => CreditKind::class,
            'price_rupiah' => RupiahCast::class,
            'is_on_sale' => 'boolean',
        ];
    }
}
