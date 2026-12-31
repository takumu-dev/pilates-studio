<?php

declare(strict_types=1);

namespace App\Modules\Credits\Data;

use App\Support\LocalDay;

/**
 * A credit that paid for a booking.
 */
final readonly class UsedCredit
{
    /**
     * @param  int  $left  the credits of the same batch that the member can still use
     */
    public function __construct(
        public CreditKind $kind,
        public LocalDay $lastValidOn,
        public int $left,
    ) {}
}
