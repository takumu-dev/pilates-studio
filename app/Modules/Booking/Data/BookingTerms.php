<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

use App\Modules\Credits\Data\MemberCredits;
use App\Support\LocalDay;
use Carbon\CarbonImmutable;

/**
 * What a booking of a session at this moment costs, and what its cancel would do.
 */
final readonly class BookingTerms
{
    /**
     * @param  MemberCredits|null  $credits  the credits that pay, or null when the member has none for this session
     * @param  int  $cancelHours  the time limit that the booking keeps
     * @param  CarbonImmutable  $cancelUntil  the last moment for a cancel that returns the credit
     * @param  bool  $isInTime  false when this moment is over
     * @param  LocalDay|null  $opensOn  the first day for a booking, or null when it is possible now
     */
    public function __construct(
        public ?MemberCredits $credits,
        public int $cancelHours,
        public CarbonImmutable $cancelUntil,
        public bool $isInTime,
        public ?LocalDay $opensOn,
    ) {}
}
