<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Data\PaymentMethod;
use App\Support\Rupiah;
use App\Support\RupiahCast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $invoice_id
 * @property Rupiah $amount_rupiah
 * @property PaymentMethod $method
 * @property string $received_on
 * @property int|null $recorded_by_id
 * @property CarbonImmutable $created_at
 */
#[Fillable(['invoice_id', 'amount_rupiah', 'method', 'received_on', 'recorded_by_id'])]
final class Payment extends Model
{
    /** A recorded payment never changes. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'amount_rupiah' => RupiahCast::class,
            'method' => PaymentMethod::class,
        ];
    }
}
