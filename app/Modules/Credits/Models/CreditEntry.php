<?php

declare(strict_types=1);

namespace App\Modules\Credits\Models;

use App\Modules\Credits\Data\CreditEntryType;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $credit_batch_id
 * @property CreditEntryType $type
 * @property int $amount
 * @property int|null $made_by_id null when the application made the entry
 * @property int|null $returns_entry_id the used credit that this entry gives back
 */
#[Fillable(['credit_batch_id', 'type', 'amount', 'made_by_id', 'returns_entry_id'])]
final class CreditEntry extends Model
{
    /** @use HasFactory<CreditEntryFactory> */
    use HasFactory;

    /** An entry never changes. */
    public const UPDATED_AT = null;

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
