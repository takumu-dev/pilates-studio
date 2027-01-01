<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Models;

use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Data\SessionKind;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;

/**
 * @property int $id
 * @property int $room_id
 * @property int $instructor_id
 * @property int $class_type_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property SessionKind $kind
 * @property CarbonImmutable|null $cancelled_at
 * @property int $version
 * @property-read ClassType $classType
 */
#[Fillable(['room_id', 'instructor_id', 'class_type_id', 'starts_at', 'ends_at', 'kind', 'cancelled_at', 'version'])]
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

    /**
     * The database refuses two sessions at the same time for one instructor, or in one room.
     */
    public static function isOverlap(QueryException $error): bool
    {
        return $error->getCode() === '23P01';
    }

    public function toData(string $instructor): SessionData
    {
        return new SessionData(
            $this->id,
            $this->kind,
            $this->room_id,
            $this->classType->name,
            $this->class_type_id,
            $instructor,
            $this->instructor_id,
            $this->starts_at,
            $this->ends_at,
            $this->cancelled_at !== null,
            $this->version,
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
            'kind' => SessionKind::class,
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
