<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Schedule\Models\Session;

final readonly class ListFutureSessionIds
{
    /**
     * @param  list<int>  $roomIds
     * @return list<int> the sessions in these rooms that did not end yet and are not cancelled
     */
    public function get(array $roomIds): array
    {
        return array_values(Session::query()
            ->whereIn('room_id', $roomIds)
            ->where('ends_at', '>', now())
            ->whereNull('cancelled_at')
            ->get()
            ->map(fn (Session $session): int => $session->id)
            ->all());
    }
}
