<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Sales\Data\InvoiceData;
use App\Support\LocalDay;
use App\Support\Rupiah;
use App\Support\RupiahCast;
use Database\Factories\Modules\Sales\Models\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The database refuses each change of an invoice, except the payment day.
 *
 * @property int $id
 * @property int $purchase_id
 * @property int $location_id
 * @property string $number
 * @property string $issued_on
 * @property Rupiah $total_rupiah
 * @property string $tax_name
 * @property int $tax_rate_percent
 * @property Rupiah $tax_rupiah
 * @property string|null $paid_on
 * @property-read Purchase $purchase
 */
#[Fillable([
    'purchase_id', 'location_id', 'number', 'issued_on', 'total_rupiah', 'tax_name', 'tax_rate_percent', 'tax_rupiah', 'paid_on',
])]
final class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function toData(): InvoiceData
    {
        $product = $this->purchase->toDetails();
        $paidOn = $this->paid_on === null ? null : LocalDay::fromString($this->paid_on);

        return new InvoiceData(
            $this->id,
            $this->number,
            $this->purchase->member_id,
            $this->location_id,
            LocalDay::fromString($this->issued_on),
            $this->total_rupiah,
            $this->tax_name,
            $this->tax_rate_percent,
            $this->tax_rupiah,
            $product,
            $paidOn,
            $paidOn === null ? null : $product->lastValidOn($paidOn),
        );
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'total_rupiah' => RupiahCast::class,
            'tax_rupiah' => RupiahCast::class,
        ];
    }
}
