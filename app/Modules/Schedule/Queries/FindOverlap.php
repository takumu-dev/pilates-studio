<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Models\Session;

final readonly class FindOverlap
{
    public function __construct(private FindSession $findSession) {}

    /**
     * @param  list<int>  $sessionIds
     * @return SessionData|null one of these sessions that has a time in common with the session
     */
    public function get(SessionData $session, array $sessionIds): ?SessionData
    {
        $overlap = Session::query()
            ->whereKey($sessionIds)
            ->whereKeyNot($session->id)
            ->where('starts_at', '<', $session->endsAt)
            ->where('ends_at', '>', $session->startsAt)
            ->first();

        return $overlap === null ? null : $this->findSession->get($overlap->id);
    }
}
