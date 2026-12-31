<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Actions;

use App\Modules\People\Data\InstructorData;
use App\Modules\People\Queries\ListInstructors;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\ChangeSessionRefusal;
use App\Modules\Schedule\Data\Overlap;
use App\Modules\Schedule\Data\SessionChange;
use App\Modules\Schedule\Data\TimeSpan;
use App\Modules\Schedule\Models\Session;
use App\Modules\Schedule\Queries\FindOverlaps;
use App\Modules\Schedule\Rules\OpenSession;
use App\Support\Refusal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Changes the instructor and the time of a session on the same day.
 */
final readonly class ChangeSession
{
    public function __construct(
        private OpenSession $openSession,
        private FindRoom $findRoom,
        private FindLocation $findLocation,
        private FindLocalDay $findLocalDay,
        private FindOverlaps $findOverlaps,
        private ListInstructors $listInstructors,
    ) {}

    /**
     * @return list<Overlap> when it is not empty, the action saved nothing
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $sessionId, SessionChange $change): array
    {
        try {
            // Two users who save at the same time can wait for each other. The database then stops
            // one of them, and the second attempt finds the overlap.
            return DB::transaction(
                fn (): array => $this->save($this->openSession->lock($userId, $sessionId), $change),
                attempts: 3,
            );
        } catch (QueryException $error) {
            throw Session::isOverlap($error) ? new Refusal(ChangeSessionRefusal::SavedAtSameTime) : $error;
        }
    }

    /**
     * @return list<Overlap>
     *
     * @throws Refusal
     */
    private function save(Session $session, SessionChange $change): array
    {
        if ($session->version !== $change->version) {
            throw new Refusal(ChangeSessionRefusal::SessionChanged);
        }

        $locationId = $this->findRoom->get($session->room_id)->location->id;

        // The present instructor can stay, also after the last day at this location.
        if ($change->instructorId !== $session->instructor_id && ! array_any(
            $this->listInstructors->get($locationId),
            fn (InstructorData $instructor): bool => $instructor->id === $change->instructorId,
        )) {
            throw new Refusal(ChangeSessionRefusal::NotInstructorHere);
        }

        // The time zone cannot change now, because this session is in the future.
        $time = TimeSpan::minutes($this->findLocation->get($locationId)->timeZone->toUtc(
            $this->findLocalDay->get($locationId, $session->starts_at),
            $change->clock,
        ), $change->minutes);

        if ($time->startsAt->isPast()) {
            throw new Refusal(ChangeSessionRefusal::StartInPast);
        }

        $overlaps = $this->findOverlaps->get($session->room_id, $change->instructorId, [$time], $session->id);

        if ($overlaps === []) {
            $session->fill([
                'instructor_id' => $change->instructorId,
                'starts_at' => $time->startsAt,
                'ends_at' => $time->endsAt,
                'version' => $session->version + 1,
            ])->save();
        }

        return $overlaps;
    }
}
