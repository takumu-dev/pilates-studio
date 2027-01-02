<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Schedule\Models\Session;
use Carbon\CarbonImmutable;

final readonly class ListNextSessions
{
    /**
     * @return array<int, CarbonImmutable> the start for the number of each session that starts from now until this time and is not cancelled
     */
    public function get(CarbonImmutable $until): array
    {
        $starts = [];

        foreach (Session::query()
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', $until)
            ->whereNull('cancelled_at')
            ->orderBy('starts_at')
            ->get() as $session) {
            $starts[$session->id] = $session->starts_at;
        }

        return $starts;
    }
}
