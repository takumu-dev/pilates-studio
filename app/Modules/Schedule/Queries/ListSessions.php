<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Models\User;
use App\Modules\Booking\Queries\CountBookings;
use App\Modules\Places\Queries\ListLocationsWithRooms;
use App\Modules\Schedule\Data\ScheduledSession;
use App\Modules\Schedule\Models\Session;
use App\Support\LocalDay;

final readonly class ListSessions
{
    public function __construct(
        private ListLocationsWithRooms $listLocations,
        private CountBookings $countBookings,
    ) {}

    /**
     * @param  LocalDay|null  $lastDay  null for one day
     * @return list<ScheduledSession> the sessions of the location that start on these days, also the cancelled ones
     */
    public function get(int $locationId, LocalDay $day, ?LocalDay $lastDay = null): array
    {
        $location = array_find($this->listLocations->get(), fn ($location): bool => $location->id === $locationId);

        if ($location === null) {
            return [];
        }

        $spots = [];

        foreach ($location->rooms as $room) {
            $spots[$room->id] = $room->reformers + $room->mats;
        }

        $timeZone = $location->details->timeZone;
        $sessions = Session::query()
            ->with('classType')
            ->whereIn('room_id', array_keys($spots))
            ->where('starts_at', '>=', $timeZone->toUtc($day))
            ->where('starts_at', '<', $timeZone->toUtc(($lastDay ?? $day)->addDays(1)))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
        $instructors = User::query()->findMany($sessions->pluck('instructor_id'))->keyBy('id');
        $taken = $this->countBookings->get(array_values($sessions->map(fn (Session $session): int => $session->id)->all()));

        return array_values($sessions->map(fn (Session $session): ScheduledSession => new ScheduledSession(
            $session->toData($instructors->findOrFail($session->instructor_id)->name),
            $spots[$session->room_id],
            $taken[$session->id] ?? 0,
            $session->starts_at->isPast(),
            $session->ends_at->isPast(),
        ))->all());
    }
}
