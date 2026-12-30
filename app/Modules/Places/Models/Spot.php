<?php

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Modules\Places\Data\SpotKind;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $room_id
 * @property SpotKind $kind
 * @property string $label
 * @property int $row
 * @property int $column
 */
#[Fillable(['room_id', 'kind', 'label', 'row', 'column'])]
final class Spot extends Model
{
    /** @use HasFactory<SpotFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'kind' => SpotKind::class,
        ];
    }
}
