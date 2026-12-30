<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Models\User;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Models\Session;

final readonly class FindSession
{
    public function get(int $sessionId): SessionData
    {
        $session = Session::query()->with('classType')->findOrFail($sessionId);

        return $session->toData(User::query()->findOrFail($session->instructor_id)->name);
    }
}
