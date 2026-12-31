<?php

declare(strict_types=1);

namespace App\Modules\Sales\Data;

use App\Modules\Credits\Data\CreditKind;
use App\Support\LocalDay;
use App\Support\Rupiah;

/**
 * What a member gets for the price. A purchase keeps these terms from the time of the sale.
 */
final readonly class ProductDetails
{
    /**
     * @param  Rupiah  $price  with the tax
     * @param  list<int>  $locationIds  the locations where a member can use the credits, from the lowest number
     */
    public function __construct(
        public string $name,
        public CreditKind $creditKind,
        public int $credits,
        public int $validDays,
        public Rupiah $price,
        public array $locationIds,
    ) {}

    /**
     * @return array<string, mixed> for the history
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'creditKind' => $this->creditKind,
            'credits' => $this->credits,
            'validDays' => $this->validDays,
            'price' => $this->price,
            'locationIds' => $this->locationIds,
        ];
    }

    /**
     * A short text that is different for different terms. The page of a sale sends it back, so that a
     * member never pays for terms that nobody saw.
     */
    public function fingerprint(): string
    {
        return hash('xxh128', json_encode($this->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * The first valid day is one of the days: 30 days from 1 March end on 30 March.
     */
    public function lastValidOn(LocalDay $firstValidOn): LocalDay
    {
        return $firstValidOn->addDays($this->validDays - 1);
    }
}
