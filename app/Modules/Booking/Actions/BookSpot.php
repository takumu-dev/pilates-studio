<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Bookings\BookingMessage;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\BookingTerms;
use App\Modules\Booking\Data\BookSpotRefusal;
use App\Modules\Booking\Data\SeenLimit;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Queries\FindBookingTerms;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\Credits\Actions\UseCredit;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\People\Actions\LockMember;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Actions\HoldRoomMap;
use App\Modules\Places\Data\RoomData;
use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Actions\HoldSession;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Data\SessionKind;
use App\Modules\Schedule\Queries\FindOverlap;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class BookSpot
{
    public function __construct(
        private FindAccess $findAccess,
        private FindSession $findSession,
        private FindRoom $findRoom,
        private FindLocalDay $findLocalDay,
        private FindBookingTerms $findTerms,
        private FindOverlap $findOverlap,
        private ListTakenSpots $listTakenSpots,
        private HoldRoomMap $holdRoomMap,
        private HoldSession $holdSession,
        private LockMember $lockMember,
        private UseCredit $useCredit,
        private SendMessage $sendMessage,
    ) {}

    /**
     * @param  int  $userId  the member, or the staff user who does this for the member
     * @param  int  $version  the version of the session on the page
     * @return int the number of the booking
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $memberId, int $sessionId, int $spotId, int $version, SeenLimit $seen): int
    {
        // The room of a session never changes, and a room stays at its location.
        $room = $this->findRoom->get($this->findSession->get($sessionId)->roomId);
        $locationId = $room->location->id;

        if ($userId !== $memberId && ! $this->findAccess->get($userId)->may(Permission::BookForMembers, $locationId)) {
            throw new Refusal(BookSpotRefusal::NotOwnLocation);
        }

        try {
            return DB::transaction(function () use ($userId, $memberId, $sessionId, $spotId, $version, $seen, $room, $locationId): int {
                // If not, a manager can remove the spot at the same time.
                $this->holdRoomMap->handle($room->id);
                $room = $this->findRoom->get($room->id);
                // If not, staff can change or cancel the session at the same time.
                $session = $this->holdSession->handle($sessionId);
                // If not, the member can book two sessions with the same time at the same time.
                $this->lockMember->handle($memberId);

                $terms = $this->findTerms->get($session, $memberId);
                $this->checkSession($session, $version, $terms, $seen);
                $this->checkSpot($room, $sessionId, $spotId, $memberId);
                $this->checkOverlap($session, $memberId);

                $entryId = $this->useCredit->handle(
                    $userId,
                    $memberId,
                    CreditKind::Group,
                    $locationId,
                    $this->findLocalDay->get($locationId, $session->startsAt),
                );

                $bookingId = Booking::query()->create([
                    'session_id' => $sessionId,
                    'spot_id' => $spotId,
                    'member_id' => $memberId,
                    'state' => BookingState::Booked,
                    'credit_entry_id' => $entryId,
                    'cancel_hours' => $terms->cancelHours,
                ])->id;
                $this->sendMessage->handle($memberId, new BookingMessage(MessageKind::Booked, $bookingId, BookingState::Booked));

                return $bookingId;
            });
        } catch (UniqueConstraintViolationException) {
            // A different member was faster, after the check.
            throw $this->spotTaken($this->findSpot($room, $spotId));
        }
    }

    /**
     * @throws Refusal
     */
    private function checkSession(SessionData $session, int $version, BookingTerms $terms, SeenLimit $seen): void
    {
        $reason = match (true) {
            $session->kind !== SessionKind::Group => BookSpotRefusal::NotGroupClass,
            $session->isCancelled => BookSpotRefusal::SessionCancelled,
            $session->startsAt->isPast() => BookSpotRefusal::SessionStarted,
            // If not, a member can pay for a time that was not on the page.
            $session->version !== $version => BookSpotRefusal::SessionChanged,
            $terms->opensOn !== null => BookSpotRefusal::NotOpenYet,
            // If not, a member can lose a credit without the warning.
            $terms->cancelHours !== $seen->cancelHours => BookSpotRefusal::LimitChanged,
            $seen->isInTime && ! $terms->isInTime => BookSpotRefusal::LimitPassed,
            default => null,
        };

        if ($reason !== null) {
            throw new Refusal($reason);
        }
    }

    /**
     * @throws Refusal
     */
    private function checkSpot(RoomData $room, int $sessionId, int $spotId, int $memberId): void
    {
        $spot = $this->findSpot($room, $spotId);
        $members = $this->listTakenSpots->get($sessionId);

        if (in_array($memberId, $members, true)) {
            throw new Refusal(BookSpotRefusal::AlreadyBooked);
        }

        if (array_key_exists($spotId, $members)) {
            throw $this->spotTaken($spot);
        }
    }

    /**
     * @throws Refusal
     */
    private function checkOverlap(SessionData $session, int $memberId): void
    {
        $other = $this->findOverlap->get($session, array_values(Booking::query()
            ->where('member_id', $memberId)
            ->whereIn('state', BookingState::active())
            ->get()
            ->map(fn (Booking $booking): int => $booking->session_id)
            ->all()));

        if ($other !== null) {
            throw new Refusal(BookSpotRefusal::Overlaps, ['class' => $other->classType]);
        }
    }

    /**
     * @throws Refusal
     */
    private function findSpot(RoomData $room, int $spotId): SpotData
    {
        return array_find($room->spots, fn (SpotData $spot): bool => $spot->id === $spotId)
            ?? throw new Refusal(BookSpotRefusal::SpotNotInRoom);
    }

    /** The page shows this above the room map, until the user selects a different spot. */
    private function spotTaken(SpotData $spot): Refusal
    {
        return new Refusal(BookSpotRefusal::SpotTaken, details: ['takenSpot' => $spot->label]);
    }
}
