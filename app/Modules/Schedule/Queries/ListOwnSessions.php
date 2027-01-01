<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Booking\Queries\CountBookings;
use App\Modules\People\Queries\ListNames;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Data\LocationWithRooms;
use App\Modules\Places\Data\RoomSummary;
use App\Modules\Places\Queries\ListLocationsWithRooms;
use App\Modules\Schedule\Data\OwnSession;
use App\Modules\Schedule\Models\Session;
use Illuminate\Database\Eloquent\Builder;

final readonly class ListOwnSessions
{
    public function __construct(
        private CountBookings $countBookings,
        private ListLocationsWithRooms $listLocations,
        private ListNames $listNames,
    ) {}

    /**
     * @param  bool  $isOld  false for the sessions of today and later, with the first one at the top. True for the
     *                       sessions that ended before today, with the last one at the top.
     * @return list<OwnSession> the sessions of the instructor at all locations, also the cancelled ones
     */
    public function get(int $instructorId, bool $isOld, int $offset, int $limit): array
    {
        $locations = $this->listLocations->get();
        $sessions = Session::query()
            ->with('classType')
            ->where('instructor_id', $instructorId)
            ->where(function (Builder $query) use ($locations, $isOld): void {
                // Without a location, there are no sessions.
                $query->whereRaw('false');

                foreach ($locations as $location) {
                    $today = $location->details->timeZone->toUtc($location->today);
                    $query->orWhere(fn (Builder $query) => $query
                        ->whereIn('room_id', array_column($location->rooms, 'id'))
                        ->where('ends_at', $isOld ? '<=' : '>', $today));
                }
            })
            ->orderBy('starts_at', $isOld ? 'desc' : 'asc')
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get();
        $name = $this->listNames->get([$instructorId])[$instructorId] ?? '';
        $taken = $this->countBookings->get(array_values($sessions->map(fn (Session $session): int => $session->id)->all()));
        $places = $this->places($locations);

        return array_values($sessions->map(function (Session $session) use ($name, $taken, $places): OwnSession {
            [$location, $room] = $places[$session->room_id];

            return new OwnSession(
                $session->toData($name),
                new LocationData($location->id, $location->details->name, $location->details->timeZone->value),
                $room->name,
                $room->reformers + $room->mats,
                $taken[$session->id] ?? 0,
            );
        })->all());
    }

    /**
     * @param  list<LocationWithRooms>  $locations
     * @return array<int, array{LocationWithRooms, RoomSummary}> the location and the room for the number of each room
     */
    private function places(array $locations): array
    {
        $places = [];

        foreach ($locations as $location) {
            foreach ($location->rooms as $room) {
                $places[$room->id] = [$location, $room];
            }
        }

        return $places;
    }
}
