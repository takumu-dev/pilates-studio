<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http;

use App\Modules\Credits\Data\CreditKind;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Data\ProductDetails;
use App\Support\Rupiah;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProductRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'credit_kind' => ['required', Rule::enum(CreditKind::class)],
            'credits' => ['required', 'integer', 'between:1,500'],
            'valid_days' => ['required', 'integer', 'between:1,1095'],
            'price' => ['required', 'integer', 'between:1,1000000000'],
            'locations' => ['required', 'array'],
            'locations.*' => ['integer', Rule::in(array_column($this->allLocations(), 'id'))],
        ];
    }

    public function details(): ProductDetails
    {
        $chosen = array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $this->array('locations'));

        return new ProductDetails(
            $this->string('name')->value(),
            CreditKind::from($this->string('credit_kind')->value()),
            $this->integer('credits'),
            $this->integer('valid_days'),
            Rupiah::fromInt($this->integer('price')),
            // Each location one time, and in the same order as in the database.
            array_values(array_filter(
                array_column($this->allLocations(), 'id'),
                fn (int $id): bool => in_array($id, $chosen, true),
            )),
        );
    }

    /**
     * @return list<LocationData>
     */
    private function allLocations(): array
    {
        return resolve(ListLocations::class)->get();
    }
}
