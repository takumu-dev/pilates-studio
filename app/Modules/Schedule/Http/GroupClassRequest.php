<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Modules\Schedule\Data\GroupClass;
use App\Modules\Schedule\Models\ClassType;
use App\Support\LocalDay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GroupClassRequest extends FormRequest
{
    public const int MIN_MINUTES = 10;

    public const int MAX_MINUTES = 240;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'class_type' => ['required', 'integer', Rule::exists(ClassType::class, 'id')],
            'instructor' => ['required', 'integer'],
            'room' => ['required', 'integer', 'max_digits:18'],
            'day' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'minutes' => ['required', 'integer', 'between:'.self::MIN_MINUTES.','.self::MAX_MINUTES],
            'repeat_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:day'],
        ];
    }

    public function groupClass(): GroupClass
    {
        return new GroupClass(
            $this->integer('class_type'),
            $this->integer('instructor'),
            $this->integer('room'),
            LocalDay::fromString($this->string('day')->value()),
            $this->string('start')->value(),
            $this->integer('minutes'),
            $this->filled('repeat_until') ? LocalDay::fromString($this->string('repeat_until')->value()) : null,
        );
    }
}
