<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Http\Controllers\Controller;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Schedule\Queries\ListNextSessions;
use Inertia\Inertia;
use Inertia\Response;

final class ScheduleController extends Controller
{
    public function __invoke(ListLocations $listLocations, ListNextSessions $listNextSessions): Response
    {
        $location = $listLocations->get()[0] ?? null;

        return Inertia::render('schedule/Schedule', [
            'location' => $location,
            'sessions' => $location === null ? [] : $listNextSessions->get($location->id),
        ]);
    }
}
