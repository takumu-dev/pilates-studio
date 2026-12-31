<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\People\Data\ChangeKind;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\People\Models\ChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of the history.
 *
 * @property int $id
 * @property ChangeKind $kind
 * @property int|null $changed_by_id
 * @property int|null $person_id
 * @property array<mixed> $old_value
 * @property array<mixed> $new_value
 * @property CarbonImmutable $created_at
 */
#[Fillable(['kind', 'changed_by_id', 'person_id', 'old_value', 'new_value'])]
final class Change extends Model
{
    /** @use HasFactory<ChangeFactory> */
    use HasFactory;

    /** The history never changes. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'kind' => ChangeKind::class,
            'old_value' => 'array',
            'new_value' => 'array',
        ];
    }
}
