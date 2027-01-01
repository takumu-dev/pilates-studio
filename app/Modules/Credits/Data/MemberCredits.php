<?php

declare(strict_types=1);

namespace App\Modules\Credits\Data;

use App\Modules\Sales\Data\ProductType;
use App\Support\LocalDay;

/**
 * The credits of one batch. They have no price, because the staff sees money only for the own locations.
 */
final readonly class MemberCredits
{
    /**
     * @param  string  $name  the product from the time of the sale
     * @param  list<int>  $locationIds  the locations where the member can use the credits
     * @param  int  $added  all credits that the batch got
     * @param  int  $left  the credits that the member can still use
     */
    public function __construct(
        public int $id,
        public string $name,
        public ProductType $productType,
        public CreditKind $kind,
        public array $locationIds,
        public int $added,
        public int $left,
        public LocalDay $firstValidOn,
        public LocalDay $lastValidOn,
    ) {}
}
