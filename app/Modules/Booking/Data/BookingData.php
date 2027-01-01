<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Modules\Credits\Data\UsedCredit;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Data\SpotData;
use App\Modules\Schedule\Data\SessionData;
use Carbon\CarbonImmutable;

final readonly class BookingData
{
    /**
     * @param  SpotData  $spot  a manager can remove it later, but the booking keeps it
     * @param  CarbonImmutable  $cancelUntil  the last moment for a cancel that returns the credit
     * @param  bool  $isInTime  true when a cancel at this moment returns the credit
     * @param  bool  $isNext  true until the session ends, false after a cancel
     * @param  bool  $canCancel  false when it is cancelled, or when the session started
     */
    public function __construct(
        public int $id,
        public int $memberId,
        public SessionData $session,
        public string $roomName,
        public LocationData $location,
        public SpotData $spot,
        public BookingState $state,
        public UsedCredit $credit,
        public CarbonImmutable $cancelUntil,
        public bool $isInTime,
        public bool $isNext,
        public bool $canCancel,
    ) {}
}
