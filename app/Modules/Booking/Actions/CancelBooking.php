<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Bookings\BookingMessage;
use App\Modules\Booking\Bookings\CancelLimit;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\CancelBookingRefusal;
use App\Modules\Booking\Data\CancelReason;
use App\Modules\Booking\Models\Booking;
use App\Modules\Credits\Actions\ReturnCredit;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Actions\HoldSession;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Each cancel of a booking uses this action, for each reason and by each person. After it, the spot
 * is free.
 */
final readonly class CancelBooking
{
    public function __construct(
        private FindAccess $findAccess,
        private FindRoom $findRoom,
        private HoldSession $holdSession,
        private ReturnCredit $returnCredit,
        private SendMessage $sendMessage,
    ) {}

    /**
     * @param  int  $userId  the member, or the staff user who does this
     * @param  bool  $expectsCredit  true when the page said that the credit returns
     * @return BookingState how the booking ended
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $bookingId, CancelReason $reason, bool $expectsCredit): BookingState
    {
        return DB::transaction(function () use ($userId, $bookingId, $reason, $expectsCredit): BookingState {
            // If not, staff can change the time of the session, and with it the time limit.
            $session = $this->holdSession->handle(Booking::query()->findOrFail($bookingId)->session_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            $isOwn = $reason === CancelReason::Member && $booking->member_id === $userId;

            if (! $isOwn && ! $this->findAccess->get($userId)
                ->may(Permission::BookForMembers, $this->findRoom->get($session->roomId)->location->id)) {
                throw new Refusal(CancelBookingRefusal::NotOwnLocation);
            }

            if ($booking->state !== BookingState::Booked) {
                throw new Refusal(CancelBookingRefusal::AlreadyCancelled);
            }

            if ($session->startsAt->isPast()) {
                throw new Refusal(CancelBookingRefusal::SessionStarted);
            }

            $isInTime = CancelLimit::of($session->startsAt, $booking->cancel_hours)->isInTime();
            $state = match (true) {
                $reason === CancelReason::Studio => BookingState::CancelledByStudio,
                $isInTime => BookingState::CancelledInTime,
                default => BookingState::CancelledLate,
            };

            // If not, a member can lose a credit without the warning, because the page was open for a long time.
            if ($state === BookingState::CancelledLate && $expectsCredit) {
                throw new Refusal(CancelBookingRefusal::LimitPassed);
            }

            $booking->update(['state' => $state, 'cancelled_at' => now(), 'cancelled_by_id' => $userId]);

            if ($state !== BookingState::CancelledLate) {
                $this->returnCredit->handle($userId, $booking->credit_entry_id);
            }

            if ($reason === CancelReason::Member) {
                $kind = $state === BookingState::CancelledLate ? MessageKind::CancelledLate : MessageKind::CancelledInTime;
                $this->sendMessage->handle($booking->member_id, new BookingMessage($kind, $bookingId, $state));
            }

            return $state;
        });
    }
}
