<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\BookSpotRefusal;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\Credits\Actions\UseCredit;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Places\Actions\HoldRoomMap;
use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Actions\HoldSession;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class BookSpot
{
    public function __construct(
        private FindSession $findSession,
        private FindRoom $findRoom,
        private HoldRoomMap $holdRoomMap,
        private HoldSession $holdSession,
        private ListTakenSpots $listTakenSpots,
        private UseCredit $useCredit,
    ) {}

    /**
     * @param  int  $version  the version of the session that the member saw
     *
     * @throws Refusal
     */
    public function handle(int $sessionId, int $version, int $spotId, int $memberId): SpotData
    {
        // The room of a session never changes.
        $roomId = $this->findSession->get($sessionId)->roomId;

        try {
            return DB::transaction(function () use ($sessionId, $version, $roomId, $spotId, $memberId): SpotData {
                // If not, a manager can remove the spot at the same time.
                $this->holdRoomMap->handle($roomId);
                // If not, staff can change or cancel the session at the same time.
                $session = $this->holdSession->handle($sessionId);

                if ($session->isCancelled) {
                    throw new Refusal(BookSpotRefusal::SessionCancelled);
                }

                if ($session->startsAt->isPast()) {
                    throw new Refusal(BookSpotRefusal::SessionStarted);
                }

                // If not, a member can pay for a time that was not on the page.
                if ($session->version !== $version) {
                    throw new Refusal(BookSpotRefusal::SessionChanged);
                }

                $spot = $this->findSpot($roomId, $spotId);
                Booking::query()->create([
                    'session_id' => $sessionId,
                    'spot_id' => $spotId,
                    'member_id' => $memberId,
                    'state' => BookingState::Booked,
                ]);
                $this->useCredit->handle($memberId, CreditKind::Group);

                return $spot;
            });
        } catch (UniqueConstraintViolationException) {
            throw in_array($memberId, $this->listTakenSpots->get($sessionId), true)
                ? new Refusal(BookSpotRefusal::AlreadyBooked)
                : new Refusal(BookSpotRefusal::SpotTaken, ['spot' => $this->findSpot($roomId, $spotId)->label]);
        }
    }

    /**
     * @throws Refusal
     */
    private function findSpot(int $roomId, int $spotId): SpotData
    {
        return array_find($this->findRoom->get($roomId)->spots, fn (SpotData $spot): bool => $spot->id === $spotId)
            ?? throw new Refusal(BookSpotRefusal::SpotNotInRoom);
    }
}
