<?php

declare(strict_types=1);

namespace App\Modules\People\Queries;

use App\Models\User;
use App\Modules\People\Data\ChangeData;
use App\Modules\People\Models\Change;

/**
 * The history, with the newest change first.
 */
final readonly class ListChanges
{
    public const int PAGE_SIZE = 50;

    /**
     * @param  int|null  $before  only the changes that are older than this one
     * @return list<ChangeData> one more than a page when there are older changes
     */
    public function get(?int $before = null): array
    {
        $changes = Change::query()
            ->when($before !== null, fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')
            ->limit(self::PAGE_SIZE + 1)
            ->get();
        $people = User::query()
            ->whereIn('id', [...$changes->pluck('changed_by_id'), ...$changes->pluck('person_id')])
            ->get()
            ->keyBy('id');

        return array_values($changes->map(fn (Change $change): ChangeData => new ChangeData(
            $change->id,
            $change->kind,
            $change->created_at,
            $people->get($change->changed_by_id)?->name,
            $people->get($change->person_id)?->name,
            $change->old_value,
            $change->new_value,
        ))->all());
    }
}
