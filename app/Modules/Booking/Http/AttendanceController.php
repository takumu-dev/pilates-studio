<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Actions\RecordAttendance;
use App\Modules\Booking\Queries\ListAttendance;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Queries\FindSession;
use App\Modules\Schedule\Queries\ListOwnSessions;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The own sessions of an instructor, and the record of who came. The staff records it on the page of
 * the session.
 */
final class AttendanceController extends Controller
{
    private const int PAGE_SIZE = 20;

    public function index(Request $request, #[CurrentUser] User $instructor, ListOwnSessions $listOwnSessions): Response
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max_digits:9']]);

        $isOld = $request->query('show') === 'old';
        $page = $request->integer('page', 1);
        // One more session tells if there is a next page.
        $sessions = $listOwnSessions->get($instructor->id, $isOld, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE + 1);

        return Inertia::render('booking/MySessions', [
            'isOld' => $isOld,
            'sessions' => array_slice($sessions, 0, self::PAGE_SIZE),
            'nextPage' => count($sessions) > self::PAGE_SIZE ? $page + 1 : null,
        ]);
    }

    public function show(
        int $session,
        #[CurrentUser] User $instructor,
        FindSession $findSession,
        FindRoom $findRoom,
        ListAttendance $listAttendance,
    ): Response {
        $data = $findSession->get($session);
        // A session of a different instructor does not exist for this instructor.
        abort_unless($data->instructorId === $instructor->id, 404);

        return Inertia::render('booking/MySession', [
            'session' => $data,
            'hasStarted' => ! $data->startsAt->isFuture(),
            'room' => $findRoom->get($data->roomId),
            'bookings' => $listAttendance->get($session),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(int $booking, AttendanceRequest $request, #[CurrentUser] User $user, RecordAttendance $recordAttendance): RedirectResponse
    {
        $recordAttendance->handle($user->id, $booking, $request->boolean('attended'));

        return back();
    }
}
