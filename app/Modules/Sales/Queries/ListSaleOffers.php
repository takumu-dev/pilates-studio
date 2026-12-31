<?php

declare(strict_types=1);

namespace App\Modules\Sales\Queries;

use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Sales\Data\ProductData;
use App\Modules\Sales\Data\SaleOffer;

/**
 * What a member can buy today at this location.
 */
final readonly class ListSaleOffers
{
    public function __construct(
        private ListProducts $listProducts,
        private FindLocation $findLocation,
        private FindLocalDay $findLocalDay,
    ) {}

    /**
     * @return list<SaleOffer>
     */
    public function get(int $locationId): array
    {
        $ratePercent = $this->findLocation->get($locationId)->taxRatePercent;
        $today = $this->findLocalDay->get($locationId);

        return array_map(
            fn (ProductData $product): SaleOffer => new SaleOffer(
                $product,
                $product->details->price->includedTax($ratePercent),
                $today,
                $product->details->lastValidOn($today),
                $product->details->fingerprint(),
            ),
            array_values(array_filter($this->listProducts->get(), fn (ProductData $product): bool => $product->isOnSale)),
        );
    }
}
