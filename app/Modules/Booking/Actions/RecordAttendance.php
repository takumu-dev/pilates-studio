<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\RecordAttendanceRefusal;
use App\Modules\Booking\Models\Booking;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Actions\HoldSession;
use App\Modules\Schedule\Data\SessionData;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Each record of who came uses this action, and also each correction. A no-show keeps the credit
 * used, so the record changes no credits.
 */
final readonly class RecordAttendance
{
    public function __construct(
        private FindAccess $findAccess,
        private FindRoom $findRoom,
        private HoldSession $holdSession,
    ) {}

    /**
     * @param  int  $userId  the instructor of the session, or the staff user who does this
     * @param  bool  $attended  false for a no-show
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $bookingId, bool $attended): void
    {
        DB::transaction(function () use ($userId, $bookingId, $attended): void {
            // If not, staff can change the time or the instructor of the session.
            $session = $this->holdSession->handle(Booking::query()->findOrFail($bookingId)->session_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if (! $this->mayRecord($userId, $session)) {
                throw new Refusal(RecordAttendanceRefusal::NotOwnSession);
            }

            if (! in_array($booking->state, BookingState::active(), true)) {
                throw new Refusal(RecordAttendanceRefusal::NotActive);
            }

            if ($session->startsAt->isFuture()) {
                throw new Refusal(RecordAttendanceRefusal::NotStarted);
            }

            $booking->update(['state' => $attended ? BookingState::Attended : BookingState::NoShow]);
        });
    }

    /**
     * An instructor also has own locations, but can record only the own sessions there.
     */
    private function mayRecord(int $userId, SessionData $session): bool
    {
        $access = $this->findAccess->get($userId);

        return ($session->instructorId === $userId && $access->may(Permission::SeeOwnSessions))
            || $access->may(Permission::ManageSessions, $this->findRoom->get($session->roomId)->location->id);
    }
}
