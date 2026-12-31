<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

final readonly class LocationDetails
{
    /**
     * @param  string  $invoiceCode  the start of the invoice numbers of this location, for example "KMG"
     * @param  int  $version  a change of the location needs it
     */
    public function __construct(
        public string $name,
        public string $address,
        public TimeZone $timeZone,
        public string $taxName,
        public int $taxRatePercent,
        public string $invoiceCode,
        public int $version = 1,
    ) {}

    /**
     * @return array<string, string|int|TimeZone> the values for the history, without the version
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
