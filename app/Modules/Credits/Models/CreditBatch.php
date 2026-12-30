<?php

declare(strict_types=1);

namespace App\Modules\Credits\Models;

use App\Modules\Credits\Data\CreditKind;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $purchase_id
 * @property CreditKind $kind
 * @property string $first_valid_on
 * @property string $last_valid_on
 */
#[Fillable(['purchase_id', 'kind', 'first_valid_on', 'last_valid_on'])]
final class CreditBatch extends Model
{
    /** @use HasFactory<CreditBatchFactory> */
    use HasFactory;

    /**
     * @return HasMany<CreditEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(CreditEntry::class);
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'kind' => CreditKind::class,
        ];
    }
}
