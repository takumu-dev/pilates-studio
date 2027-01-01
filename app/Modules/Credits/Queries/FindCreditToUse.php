<?php

declare(strict_types=1);

namespace App\Modules\Credits\Queries;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Data\MemberCredits;
use App\Support\LocalDay;

/**
 * The credits that pay for a session. When more than one batch is possible, it is the batch that
 * expires first. When two expire on the same day, it is the batch of the older purchase.
 */
final readonly class FindCreditToUse
{
    public function __construct(private ListMemberCredits $listMemberCredits) {}

    /**
     * @param  LocalDay  $day  the day of the session at its location
     */
    public function get(int $memberId, CreditKind $kind, int $locationId, LocalDay $day): ?MemberCredits
    {
        return array_find(
            $this->listMemberCredits->get([$memberId])[$memberId],
            fn (MemberCredits $credits): bool => $credits->left > 0
                && $credits->kind === $kind
                && in_array($locationId, $credits->locationIds, true)
                && ! $day->isBefore($credits->firstValidOn)
                && ! $credits->lastValidOn->isBefore($day),
        );
    }
}
