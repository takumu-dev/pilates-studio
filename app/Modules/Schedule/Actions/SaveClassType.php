<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Actions;

use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\Schedule\Data\ClassTypeDetails;
use App\Modules\Schedule\Data\SaveClassTypeRefusal;
use App\Modules\Schedule\Models\ClassType;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A new length is only for new sessions. The present sessions keep their length.
 */
final readonly class SaveClassType
{
    public function __construct(private RecordChange $recordChange) {}

    /**
     * @param  int|null  $classTypeId  null for a new class type
     *
     * @throws Refusal
     */
    public function handle(int $userId, ?int $classTypeId, ClassTypeDetails $details): void
    {
        try {
            DB::transaction(function () use ($userId, $classTypeId, $details): void {
                $type = $classTypeId === null
                    ? new ClassType
                    : ClassType::query()->lockForUpdate()->findOrFail($classTypeId);
                $old = $type->exists ? $type->toDetails()->toArray() : [];
                $new = $details->toArray();

                if ($old === $new) {
                    return;
                }

                $type->fill($new)->save();
                $this->recordChange->handle(ChangeKind::ClassType, $userId, null, $old, $new);
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(SaveClassTypeRefusal::NameTaken, ['name' => $details->name]);
        }
    }
}
