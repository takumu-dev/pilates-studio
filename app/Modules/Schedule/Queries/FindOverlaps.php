<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Queries;

use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\Overlap;
use App\Modules\Schedule\Data\OverlapKind;
use App\Modules\Schedule\Data\TimeSpan;
use App\Modules\Schedule\Models\Session;
use Illuminate\Database\Eloquent\Builder;

/**
 * An instructor has one session at a time, in all locations together. A group class uses the full
 * room. A cancelled session does not block them.
 */
final readonly class FindOverlaps
{
    public function __construct(
        private FindRoom $findRoom,
        private FindSession $findSession,
    ) {}

    /**
     * @param  non-empty-list<TimeSpan>  $times
     * @param  int|null  $sessionId  the session that gets a new time, if it is not a new session
     * @return list<Overlap> the first one first
     */
    public function get(int $roomId, int $instructorId, array $times, ?int $sessionId = null): array
    {
        $others = Session::query()
            ->whereNull('cancelled_at')
            ->when($sessionId !== null, fn (Builder $query) => $query->whereKeyNot($sessionId))
            ->where(fn (Builder $query) => $query->where('room_id', $roomId)->orWhere('instructor_id', $instructorId))
            ->where(function (Builder $query) use ($times): void {
                foreach ($times as $time) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->where('starts_at', '<', $time->endsAt)
                        ->where('ends_at', '>', $time->startsAt));
                }
            })
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
        $overlaps = [];

        foreach ($times as $time) {
            foreach ($others as $other) {
                if (! $time->overlaps(new TimeSpan($other->starts_at, $other->ends_at))) {
                    continue;
                }

                if ($other->instructor_id === $instructorId) {
                    $overlaps[] = $this->overlap($time, OverlapKind::Instructor, $other);
                }

                if ($other->room_id === $roomId) {
                    $overlaps[] = $this->overlap($time, OverlapKind::Room, $other);
                }
            }
        }

        return $overlaps;
    }

    private function overlap(TimeSpan $time, OverlapKind $kind, Session $other): Overlap
    {
        $room = $this->findRoom->get($other->room_id);

        return new Overlap($time, $kind, $this->findSession->get($other->id), $room->name, $room->location->name);
    }
}
