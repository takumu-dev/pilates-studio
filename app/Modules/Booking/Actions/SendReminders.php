<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Bookings\BookingMessage;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\Schedule\Queries\ListNextSessions;

/**
 * Reminds each member one day before the session. A booking that is made later than that gets no
 * reminder. The task can run late or again: until the start of the session, it finds the same bookings,
 * and the occasion stops a second email.
 */
final readonly class SendReminders
{
    public function __construct(
        private ListNextSessions $listNextSessions,
        private SendMessage $sendMessage,
    ) {}

    public function handle(): void
    {
        foreach ($this->listNextSessions->get(now()->addDay()) as $sessionId => $startsAt) {
            $bookings = Booking::query()
                ->where('session_id', $sessionId)
                ->where('state', BookingState::Booked)
                ->where('created_at', '<=', $startsAt->subDay())
                ->orderBy('id')
                ->get();

            foreach ($bookings as $booking) {
                // There is no lock: after a cancel at this moment, the message is not useful any more and does not go out.
                $this->sendMessage->handle(
                    $booking->member_id,
                    new BookingMessage(MessageKind::Reminder, $booking->id, BookingState::Booked),
                    "session {$sessionId}",
                );
            }
        }
    }
}
