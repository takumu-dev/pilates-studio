<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An amount of money. It has no decimals and is never below zero.
 */
final readonly class Rupiah implements JsonSerializable, Stringable
{
    private function __construct(public int $amount) {}

    public static function fromInt(int $amount): self
    {
        if ($amount < 0) {
            throw new InvalidArgumentException("{$amount} is not an amount of money.");
        }

        return new self($amount);
    }

    /**
     * The tax in a price that includes tax: price × rate ÷ (100 + rate). Half a rupiah is rounded up.
     */
    public function includedTax(int $ratePercent): self
    {
        $divisor = 100 + $ratePercent;

        return new self(intdiv(2 * $this->amount * $ratePercent + $divisor, 2 * $divisor));
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount;
    }

    /**
     * For example "Rp2.250.000", in each language.
     */
    #[\Override]
    public function __toString(): string
    {
        return 'Rp'.number_format($this->amount, 0, ',', '.');
    }

    #[\Override]
    public function jsonSerialize(): int
    {
        return $this->amount;
    }
}
