<?php

declare(strict_types=1);

namespace App\Modules\Places\Models;

use Database\Factories\Modules\Places\Models\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $location_id
 * @property string $name
 * @property int $rows
 * @property int $columns
 * @property int $version
 * @property-read Location $location
 * @property-read Collection<int, Spot> $spots
 */
#[Fillable(['location_id', 'name', 'rows', 'columns', 'version'])]
final class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * The room map, without the removed spots.
     *
     * @return HasMany<Spot, $this>
     */
    public function spots(): HasMany
    {
        return $this->hasMany(Spot::class)->whereNull('removed_at')->orderBy('row')->orderBy('column');
    }
}
