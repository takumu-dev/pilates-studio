<?php

declare(strict_types=1);

namespace App\Modules\Places\Models;

use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Data\SpotDetails;
use App\Modules\Places\Data\SpotKind;
use Carbon\CarbonImmutable;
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
 * @property CarbonImmutable|null $removed_at
 */
#[Fillable(['room_id', 'kind', 'label', 'row', 'column', 'removed_at'])]
final class Spot extends Model
{
    /** @use HasFactory<SpotFactory> */
    use HasFactory;

    public function toData(): SpotData
    {
        return new SpotData($this->id, $this->kind, $this->label, $this->row, $this->column);
    }

    public function isSameSpot(SpotDetails $details): bool
    {
        return $this->row === $details->row
            && $this->column === $details->column
            && $this->kind === $details->kind;
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'kind' => SpotKind::class,
            'removed_at' => 'immutable_datetime',
        ];
    }
}
