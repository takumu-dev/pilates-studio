<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Support\LocalDay;

/**
 * One month of a membership. It ends on the day before the next month starts: 15 January to 14 February.
 */
final readonly class MembershipMonth
{
    public LocalDay $lastDay;

    /**
     * @param  int  $startDay  the day of the calendar month on which each month of the membership starts. In
     *                         a short month, this is the last day: 31 January, 28 February, 31 March.
     */
    public function __construct(LocalDay $firstDay, int $startDay)
    {
        $this->lastDay = $firstDay->inNextMonth($startDay)->addDays(-1);
    }
}
