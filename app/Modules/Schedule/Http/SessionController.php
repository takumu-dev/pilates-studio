<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Queries\CountBookings;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\ListInstructors;
use App\Modules\Places\Data\LocationWithRooms;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListLocationsWithRooms;
use App\Modules\Schedule\Actions\CancelSession;
use App\Modules\Schedule\Actions\ChangeSession;
use App\Modules\Schedule\Actions\MakeGroupClass;
use App\Modules\Schedule\Data\Overlap;
use App\Modules\Schedule\Queries\FindSession;
use App\Modules\Schedule\Queries\ListClassTypes;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class SessionController extends Controller
{
    public function __construct(
        private readonly FindAccess $findAccess,
        private readonly FindRoom $findRoom,
        private readonly ListInstructors $listInstructors,
    ) {}

    public function create(
        ScheduleRequest $request,
        #[CurrentUser] User $user,
        ListLocationsWithRooms $listLocations,
        ListClassTypes $listClassTypes,
    ): Response {
        $access = $this->findAccess->get($user->id);
        $locations = array_values(array_filter(
            $listLocations->get(),
            fn (LocationWithRooms $location): bool => $access->worksAt($location->id),
        ));

        return Inertia::render('schedule/NewClass', [
            'classTypes' => $listClassTypes->get(),
            'locations' => array_map(fn (LocationWithRooms $location): array => [
                'id' => $location->id,
                'name' => $location->details->name,
                'timeZone' => $location->details->timeZone,
                'today' => $location->today,
                'rooms' => $location->rooms,
                'instructors' => $this->listInstructors->get($location->id),
            ], $locations),
            'locationId' => $request->location($locations)?->id,
            'day' => $request->day(),
            'minMinutes' => GroupClassRequest::MIN_MINUTES,
            'maxMinutes' => GroupClassRequest::MAX_MINUTES,
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(GroupClassRequest $request, #[CurrentUser] User $user, MakeGroupClass $makeGroupClass): RedirectResponse
    {
        $class = $request->groupClass();
        $overlaps = $makeGroupClass->handle($user->id, $class);

        if ($overlaps !== []) {
            return $this->backWithOverlaps($overlaps);
        }

        $this->flash(Lang::choice('schedule.made', count($class->days())));

        return to_route('schedule', [
            'location' => $this->findRoom->get($class->roomId)->location->id,
            'day' => (string) $class->day,
        ]);
    }

    public function show(int $session, #[CurrentUser] User $user, FindSession $findSession, CountBookings $countBookings): Response
    {
        $data = $findSession->get($session);
        $room = $this->findRoom->get($data->roomId);
        // A session at a different location does not exist for a manager or the front desk.
        abort_unless($this->findAccess->get($user->id)->worksAt($room->location->id), 404);

        return Inertia::render('schedule/Session', [
            'session' => $data,
            'hasStarted' => $data->startsAt->isPast(),
            'taken' => $countBookings->get([$session])[$session] ?? 0,
            'room' => $room,
            'instructors' => $this->listInstructors->get($room->location->id),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(int $session, SessionChangeRequest $request, #[CurrentUser] User $user, ChangeSession $changeSession): RedirectResponse
    {
        $overlaps = $changeSession->handle($user->id, $session, $request->change());

        if ($overlaps !== []) {
            return $this->backWithOverlaps($overlaps);
        }

        $this->flash(Lang::string('schedule.changed'));

        return to_route('sessions.show', $session);
    }

    /**
     * @throws Refusal
     */
    public function cancel(int $session, #[CurrentUser] User $user, CancelSession $cancelSession): RedirectResponse
    {
        $cancelSession->handle($user->id, $session);
        $this->flash(Lang::string('schedule.session_cancelled'));

        return to_route('sessions.show', $session);
    }

    /**
     * @param  non-empty-list<Overlap>  $overlaps
     */
    private function backWithOverlaps(array $overlaps): RedirectResponse
    {
        Inertia::flash('overlaps', $overlaps);

        return back();
    }

    private function flash(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
