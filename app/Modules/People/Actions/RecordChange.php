<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\People\Data\ChangeKind;
use App\Modules\People\Models\Change;

/**
 * Adds one line to the history. Call it inside the transaction of the change.
 */
final readonly class RecordChange
{
    /**
     * @param  int|null  $changedById  null when the application makes the change, for example with a command
     * @param  int|null  $personId  the person that the change is about
     * @param  array<string, mixed>  $oldValue
     * @param  array<string, mixed>  $newValue
     */
    public function handle(ChangeKind $kind, ?int $changedById, ?int $personId, array $oldValue, array $newValue): void
    {
        Change::query()->create([
            'kind' => $kind,
            'changed_by_id' => $changedById,
            'person_id' => $personId,
            'old_value' => $oldValue,
            'new_value' => $newValue,
        ]);
    }
}
