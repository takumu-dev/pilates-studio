<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Actions;

use App\Modules\People\Data\InstructorData;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\ListInstructors;
use App\Modules\Places\Actions\HoldLocation;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\GroupClass;
use App\Modules\Schedule\Data\MakeGroupClassRefusal;
use App\Modules\Schedule\Data\Overlap;
use App\Modules\Schedule\Data\SessionKind;
use App\Modules\Schedule\Data\TimeSpan;
use App\Modules\Schedule\Models\Session;
use App\Modules\Schedule\Queries\FindOverlaps;
use App\Support\LocalDay;
use App\Support\Refusal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Makes one session, or one session for each week of a repeat. After this, nothing connects them.
 */
final readonly class MakeGroupClass
{
    public function __construct(
        private FindAccess $findAccess,
        private FindRoom $findRoom,
        private FindLocation $findLocation,
        private FindOverlaps $findOverlaps,
        private HoldLocation $holdLocation,
        private ListInstructors $listInstructors,
    ) {}

    /**
     * @return list<Overlap> when it is not empty, the action saved nothing
     *
     * @throws Refusal
     */
    public function handle(int $userId, GroupClass $class): array
    {
        $locationId = $this->findRoom->get($class->roomId)->location->id;

        if (! $this->findAccess->get($userId)->may(Permission::ManageSessions, $locationId)) {
            throw new Refusal(MakeGroupClassRefusal::NotOwnLocation);
        }

        if (! array_any(
            $this->listInstructors->get($locationId),
            fn (InstructorData $instructor): bool => $instructor->id === $class->instructorId,
        )) {
            throw new Refusal(MakeGroupClassRefusal::NotInstructorHere);
        }

        // 366 days are also sufficient for a leap year. A repeat has the same number of sessions with 365.
        if ($class->repeatUntil !== null && $class->day->addDays(366)->isBefore($class->repeatUntil)) {
            throw new Refusal(MakeGroupClassRefusal::RepeatTooLong);
        }

        try {
            // Two users who save at the same time can wait for each other. The database then stops
            // one of them, and the second attempt finds the overlap.
            return DB::transaction(fn (): array => $this->save($locationId, $class), attempts: 3);
        } catch (QueryException $error) {
            throw Session::isOverlap($error) ? new Refusal(MakeGroupClassRefusal::SavedAtSameTime) : $error;
        }
    }

    /**
     * @return list<Overlap>
     *
     * @throws Refusal
     */
    private function save(int $locationId, GroupClass $class): array
    {
        // If not, the owner can change the time zone at the same time.
        $this->holdLocation->handle($locationId);
        $timeZone = $this->findLocation->get($locationId)->timeZone;
        $times = array_map(
            fn (LocalDay $day): TimeSpan => TimeSpan::minutes($timeZone->toUtc($day, $class->clock), $class->minutes),
            $class->days(),
        );

        if ($times[0]->startsAt->isPast()) {
            throw new Refusal(MakeGroupClassRefusal::StartInPast);
        }

        $overlaps = $this->findOverlaps->get($class->roomId, $class->instructorId, $times);

        if ($overlaps === []) {
            foreach ($times as $time) {
                Session::query()->create([
                    'room_id' => $class->roomId,
                    'instructor_id' => $class->instructorId,
                    'class_type_id' => $class->classTypeId,
                    'kind' => SessionKind::Group,
                    'starts_at' => $time->startsAt,
                    'ends_at' => $time->endsAt,
                ]);
            }
        }

        return $overlaps;
    }
}
