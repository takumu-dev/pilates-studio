<?php

declare(strict_types=1);

namespace App\Modules\Places\Http;

use App\Modules\Places\Data\LocationDetails;
use App\Modules\Places\Data\TimeZone;
use App\Modules\Places\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class LocationRequest extends FormRequest
{
    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->merge(['invoice_code' => Str::upper($this->string('invoice_code')->value())]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:255'],
            'time_zone' => ['required', Rule::enum(TimeZone::class)],
            'tax_name' => ['required', 'string', 'max:20'],
            'tax_rate_percent' => ['required', 'integer', 'between:0,100'],
            'version' => [Rule::requiredIf($this->route('location') !== null), 'nullable', 'integer'],
            'invoice_code' => [
                'required', 'string', 'alpha_num:ascii', 'between:2,5',
                Rule::unique(Location::class)->ignore($this->route('location')),
            ],
        ];
    }

    public function details(): LocationDetails
    {
        return new LocationDetails(
            $this->string('name')->value(),
            $this->string('address')->value(),
            TimeZone::from($this->string('time_zone')->value()),
            $this->string('tax_name')->value(),
            $this->integer('tax_rate_percent'),
            $this->string('invoice_code')->value(),
            $this->integer('version', 1),
        );
    }
}
