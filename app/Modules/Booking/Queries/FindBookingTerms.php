<?php

declare(strict_types=1);

namespace App\Modules\Booking\Queries;

use App\Modules\Booking\Bookings\CancelLimit;
use App\Modules\Booking\Data\BookingTerms;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Queries\FindCreditToUse;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\SessionData;

final readonly class FindBookingTerms
{
    public function __construct(
        private FindBookingSettings $findSettings,
        private FindRoom $findRoom,
        private FindLocalDay $findLocalDay,
        private FindCreditToUse $findCreditToUse,
    ) {}

    /**
     * @param  int|null  $memberId  null when the staff user did not select a member yet
     */
    public function get(SessionData $session, ?int $memberId): BookingTerms
    {
        $settings = $this->findSettings->get();
        $limit = CancelLimit::of($session->startsAt, $settings->cancelHours);
        $locationId = $this->findRoom->get($session->roomId)->location->id;
        $day = $this->findLocalDay->get($locationId, $session->startsAt);
        $opensOn = $day->addDays(-$settings->daysAhead);

        return new BookingTerms(
            $memberId === null ? null : $this->findCreditToUse->get($memberId, CreditKind::Group, $locationId, $day),
            $settings->cancelHours,
            $limit->time,
            $limit->isInTime(),
            $this->findLocalDay->get($locationId)->isBefore($opensOn) ? $opensOn : null,
        );
    }
}
