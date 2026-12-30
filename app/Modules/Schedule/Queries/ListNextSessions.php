<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Models\User;
use App\Modules\Places\Queries\ListRoomIds;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Models\Session;

final readonly class ListNextSessions
{
    public function __construct(private ListRoomIds $listRoomIds) {}

    /**
     * @return list<SessionData> the sessions of the location that start in the next seven days
     */
    public function get(int $locationId): array
    {
        $sessions = Session::query()
            ->with('classType')
            ->whereIn('room_id', $this->listRoomIds->get($locationId))
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addDays(7))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
        $instructors = User::query()->findMany($sessions->pluck('instructor_id'))->keyBy('id');

        return array_values($sessions->map(
            fn (Session $session): SessionData => $session->toData($instructors->findOrFail($session->instructor_id)->name),
        )->all());
    }
}
