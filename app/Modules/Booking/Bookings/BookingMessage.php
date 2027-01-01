<?php

declare(strict_types=1);

namespace App\Modules\Booking\Bookings;

use App\Modules\Booking\Data\BookingData;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Queries\FindBooking;
use App\Modules\Messages\Data\Message;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\Places\Data\TimeZone;
use Illuminate\Support\Facades\Lang;

/**
 * An email about one booking. It reads the booking when it goes out, because the email can wait in the
 * queue while the member cancels.
 */
final readonly class BookingMessage implements Message
{
    /**
     * @param  BookingState  $state  the email goes out only when the booking still has this state
     */
    public function __construct(
        private MessageKind $kind,
        private int $bookingId,
        private BookingState $state,
    ) {}

    #[\Override]
    public function kind(): MessageKind
    {
        return $this->kind;
    }

    /**
     * Only the owner and the staff type the names of class types, locations and spots. The name of the
     * instructor is not here, because each person can type the own name.
     */
    #[\Override]
    public function values(): array
    {
        $booking = $this->booking();
        $timeZone = TimeZone::from($booking->location->timeZone);
        $limit = "{$timeZone->longDayText($booking->cancelUntil)}, {$timeZone->clockText($booking->cancelUntil)}";

        return [
            'class' => $booking->session->classType,
            'day' => $timeZone->longDayText($booking->session->startsAt),
            'time' => $timeZone->clockText($booking->session->startsAt),
            'location' => $booking->location->name,
            'spot' => $booking->spot->label,
            'cancel' => $booking->isInTime
                ? Lang::string('booking.returns_until', ['time' => $limit])
                : Lang::string('booking.returns_no_more'),
        ];
    }

    /**
     * After the cancel, this page opens the old bookings of the member.
     */
    #[\Override]
    public function link(): string
    {
        return route('bookings.show', $this->bookingId);
    }

    /**
     * A member needs the record of a cancel also after the start of the session, for example to know that
     * the credit is lost.
     */
    #[\Override]
    public function isUseful(string $address): bool
    {
        $booking = $this->booking();

        return $booking->state === $this->state
            && ($this->state !== BookingState::Booked || $booking->session->startsAt->isFuture());
    }

    private function booking(): BookingData
    {
        return resolve(FindBooking::class)->get($this->bookingId);
    }
}
