<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\People\Queries\ListNames;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Models\Session;

final readonly class ListSessionsById
{
    public function __construct(private ListNames $listNames) {}

    /**
     * @param  list<int>  $sessionIds
     * @return array<int, SessionData> the session for each number
     */
    public function get(array $sessionIds): array
    {
        $found = Session::query()->with('classType')->findMany($sessionIds);
        $instructors = $this->listNames->get(array_values($found->map(fn (Session $session): int => $session->instructor_id)->all()));
        $sessions = [];

        foreach ($found as $session) {
            $sessions[$session->id] = $session->toData($instructors[$session->instructor_id]);
        }

        return $sessions;
    }
}
