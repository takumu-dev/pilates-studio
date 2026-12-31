<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class LocationDetails
{
    /**
     * @param  string  $invoiceCode  the start of the invoice numbers of this location, for example "KMG"
     */
    public function __construct(
        public string $name,
        public string $address,
        public TimeZone $timeZone,
        public string $taxName,
        public int $taxRatePercent,
        public string $invoiceCode,
    ) {}

    /**
     * @return array<string, string|int|TimeZone> for the history
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'address' => $this->address,
            'timeZone' => $this->timeZone,
            'taxName' => $this->taxName,
            'taxRatePercent' => $this->taxRatePercent,
            'invoiceCode' => $this->invoiceCode,
        ];
    }
}
