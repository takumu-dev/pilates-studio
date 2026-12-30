<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Models;

use App\Modules\Schedule\Data\SessionData;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $room_id
 * @property int $instructor_id
 * @property int $class_type_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property-read ClassType $classType
 */
#[Fillable(['room_id', 'instructor_id', 'class_type_id', 'starts_at', 'ends_at'])]
final class Session extends Model
{
    /** @use HasFactory<SessionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    public function toData(string $instructor): SessionData
    {
        return new SessionData(
            $this->id,
            $this->room_id,
            $this->classType->name,
            $instructor,
            $this->starts_at,
            $this->ends_at,
        );
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }
}
