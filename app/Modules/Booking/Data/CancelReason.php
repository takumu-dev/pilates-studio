<?php

declare(strict_types=1);

namespace App\Modules\Booking\Data;

/**
 * Who wants the cancel. It decides whether the time limit is valid.
 */
enum CancelReason
{
    /** The member, or a staff user for the member. */
    case Member;
    /** The studio, for example when it cancels the session. The credit always returns. */
    case Studio;
}
