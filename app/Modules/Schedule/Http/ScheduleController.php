<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Queries\FindBookingSettings;
use App\Modules\Booking\Queries\ListBookedSessionIds;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindMember;
use App\Modules\People\Queries\ListInstructors;
use App\Modules\Places\Data\LocationWithRooms;
use App\Modules\Places\Queries\ListLocationsWithRooms;
use App\Modules\Schedule\Data\ScheduledSession;
use App\Modules\Schedule\Queries\ListClassTypes;
use App\Modules\Schedule\Queries\ListSessions;
use App\Support\LocalDay;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff see a week of an own location. All other users see one day of a location, and so does a
 * staff user who books for a member.
 */
final class ScheduleController extends Controller
{
    public function __construct(
        private readonly ListInstructors $listInstructors,
        private readonly ListSessions $listSessions,
    ) {}

    public function __invoke(
        ScheduleRequest $request,
        #[CurrentUser] User $user,
        FindAccess $findAccess,
        ListLocationsWithRooms $listLocations,
        ListClassTypes $listClassTypes,
        ListBookedSessionIds $listBookedSessionIds,
        FindBookingSettings $findSettings,
        FindMember $findMember,
    ): Response {
        $access = $findAccess->get($user->id);
        $locations = $listLocations->get();
        // The staff user books for this member.
        $member = $access->may(Permission::BookForMembers) ? $findMember->get($request->integer('member')) : null;

        if ($access->may(Permission::ManageSessions)) {
            $locations = array_values(array_filter(
                $locations,
                fn (LocationWithRooms $location): bool => $access->worksAt($location->id),
            ));

            if ($member === null) {
                return $this->week($request, $locations);
            }
        }

        $location = $request->location($locations, $access->locationIds[0] ?? $user->home_location_id);
        $days = $location === null ? [] : $this->days($location->today, $findSettings->get()->daysAhead + 1);
        $chosen = (string) $request->day();
        $day = array_find($days, fn (LocalDay $day): bool => (string) $day === $chosen) ?? $location?->today;
        $sessions = $location === null || $day === null ? [] : $this->listSessions->get($location->id, $day);

        return Inertia::render('schedule/Schedule', [
            ...$this->place($locations, $location),
            'days' => $days,
            'day' => $day,
            'classTypes' => $listClassTypes->get(),
            'sessions' => $sessions,
            'member' => $member === null ? null : ['id' => $member->id, 'name' => $member->name],
            'bookedSessionIds' => $listBookedSessionIds->get($member->id ?? $user->id, array_map(
                fn (ScheduledSession $scheduled): int => $scheduled->session->id,
                $sessions,
            )),
        ]);
    }

    /**
     * @param  list<LocationWithRooms>  $locations
     */
    private function week(ScheduleRequest $request, array $locations): Response
    {
        $location = $request->location($locations);
        $day = $request->day() ?? $location?->today;
        $days = $day === null ? [] : $this->days($day->monday(), 7);

        return Inertia::render('schedule/Week', [
            ...$this->place($locations, $location),
            'days' => $days,
            'day' => $day,
            'rooms' => $location->rooms ?? [],
            'sessions' => $location === null || $days === []
                ? []
                : $this->listSessions->get($location->id, $days[0], $days[6]),
        ]);
    }

    /**
     * @param  list<LocationWithRooms>  $locations
     * @return array<string, mixed>
     */
    private function place(array $locations, ?LocationWithRooms $location): array
    {
        return [
            'locations' => array_map(fn (LocationWithRooms $location): array => [
                'id' => $location->id,
                'name' => $location->details->name,
                'timeZone' => $location->details->timeZone,
            ], $locations),
            'locationId' => $location?->id,
            'today' => $location?->today,
            'instructors' => $location === null ? [] : $this->listInstructors->get($location->id),
        ];
    }

    /**
     * @return list<LocalDay>
     */
    private function days(LocalDay $first, int $count): array
    {
        return array_map($first->addDays(...), range(0, $count - 1));
    }
}
