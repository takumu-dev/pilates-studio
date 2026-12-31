<?php

declare(strict_types=1);

namespace App\Modules\Places\Http;

use App\Modules\Places\Data\RoomDetails;
use App\Modules\Places\Data\SpotDetails;
use App\Modules\Places\Data\SpotKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class RoomRequest extends FormRequest
{
    /** On a phone, more columns are too small for a finger. */
    public const int MAX_COLUMNS = 8;

    public const int MAX_ROWS = 12;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'rows' => ['required', 'integer', 'between:1,'.self::MAX_ROWS],
            'columns' => ['required', 'integer', 'between:1,'.self::MAX_COLUMNS],
            'version' => [Rule::requiredIf($this->route('room') !== null), 'nullable', 'integer'],
            'spots' => ['present', 'list', 'max:'.(self::MAX_ROWS * self::MAX_COLUMNS)],
            'spots.*.kind' => ['required', Rule::enum(SpotKind::class)],
            'spots.*.label' => ['required', 'string', 'alpha_num', 'max:4', 'distinct:ignore_case'],
            'spots.*.row' => ['required', 'integer', 'min:1', 'lte:rows'],
            'spots.*.column' => ['required', 'integer', 'min:1', 'lte:columns'],
        ];
    }

    /**
     * A position has not more than one spot.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $positions = array_map(
                fn (SpotDetails $spot): string => "{$spot->row}-{$spot->column}",
                $this->details()->spots,
            );

            if (count($positions) !== count(array_unique($positions))) {
                $validator->errors()->add('spots', Lang::string('places.one_spot_at_a_position'));
            }
        }];
    }

    public function details(): RoomDetails
    {
        $spots = [];

        foreach (array_keys($this->array('spots')) as $index) {
            $spots[] = new SpotDetails(
                SpotKind::from($this->string("spots.{$index}.kind")->value()),
                $this->string("spots.{$index}.label")->value(),
                $this->integer("spots.{$index}.row"),
                $this->integer("spots.{$index}.column"),
            );
        }

        return new RoomDetails(
            $this->string('name')->value(),
            $this->integer('rows'),
            $this->integer('columns'),
            $spots,
        );
    }
}
