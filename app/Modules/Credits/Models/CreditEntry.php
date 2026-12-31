<?php

declare(strict_types=1);

namespace App\Modules\Credits\Models;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $credit_batch_id
 * @property CreditEntryType $type
 * @property int $amount
 * @property int|null $made_by_id null when the application made the entry
 */
#[Fillable(['credit_batch_id', 'type', 'amount', 'made_by_id'])]
final class CreditEntry extends Model
{
    /** @use HasFactory<CreditEntryFactory> */
    use HasFactory;

    /** An entry never changes. */
    public const UPDATED_AT = null;

    /**
     * @param  Builder<self>  $query
     * @param  list<int>  $purchaseIds
     */
    #[Scope]
    protected function ofPurchases(Builder $query, array $purchaseIds, CreditKind $kind): void
    {
        $query->whereIn('credit_batch_id', CreditBatch::query()
            ->select('id')
            ->whereIn('purchase_id', $purchaseIds)
            ->where('kind', $kind));
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => CreditEntryType::class,
        ];
    }
}
