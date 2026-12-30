<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\BookSpotRefusal;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\Credits\Actions\UseCredit;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class BookSpot
{
    public function __construct(
        private FindSession $findSession,
        private FindRoom $findRoom,
        private ListTakenSpots $listTakenSpots,
        private UseCredit $useCredit,
    ) {}

    /**
     * @throws Refusal
     */
    public function handle(int $sessionId, int $spotId, int $memberId): SpotData
    {
        $spots = $this->findRoom->get($this->findSession->get($sessionId)->roomId)->spots;
        $spot = array_find($spots, fn (SpotData $spot): bool => $spot->id === $spotId)
            ?? throw new Refusal(BookSpotRefusal::SpotNotInRoom);

        try {
            DB::transaction(function () use ($sessionId, $spotId, $memberId): void {
                Booking::query()->create([
                    'session_id' => $sessionId,
                    'spot_id' => $spotId,
                    'member_id' => $memberId,
                    'state' => BookingState::Booked,
                ]);
                $this->useCredit->handle($memberId, CreditKind::Group);
            });
        } catch (UniqueConstraintViolationException) {
            throw in_array($memberId, $this->listTakenSpots->get($sessionId), true)
                ? new Refusal(BookSpotRefusal::AlreadyBooked)
                : new Refusal(BookSpotRefusal::SpotTaken, ['spot' => $spot->label]);
        }

        return $spot;
    }
}
