<?php

declare(strict_types=1);

namespace App\Support;

use BackedEnum;

/**
 * The reasons of one action. The value of each case is the key of its text, for example
 * "booking.refusals.spot_taken".
 */
interface RefusalReason extends BackedEnum {}
