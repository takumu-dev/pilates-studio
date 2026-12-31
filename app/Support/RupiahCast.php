<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Gives a column with the name "…_rupiah" as Rupiah.
 *
 * @implements CastsAttributes<Rupiah, Rupiah>
 */
final readonly class RupiahCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    #[\Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): Rupiah
    {
        return is_numeric($value)
            ? Rupiah::fromInt((int) $value)
            : throw new InvalidArgumentException("{$key} has no amount.");
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[\Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): int
    {
        return $value instanceof Rupiah
            ? $value->amount
            : throw new InvalidArgumentException("{$key} needs an amount in rupiah.");
    }
}
