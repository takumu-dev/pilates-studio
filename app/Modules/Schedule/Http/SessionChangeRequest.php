<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Modules\Schedule\Data\SessionChange;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Validator;

final class SessionChangeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instructor' => ['required', 'integer'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'version' => ['required', 'integer'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $minutes = $validator->errors()->isEmpty() ? $this->minutes() : null;

            if ($minutes !== null && ($minutes < GroupClassRequest::MIN_MINUTES || $minutes > GroupClassRequest::MAX_MINUTES)) {
                $validator->errors()->add('end', Lang::string('schedule.length_not_possible', [
                    'min' => GroupClassRequest::MIN_MINUTES,
                    'max' => GroupClassRequest::MAX_MINUTES,
                ]));
            }
        }];
    }

    public function change(): SessionChange
    {
        return new SessionChange(
            $this->integer('instructor'),
            $this->string('start')->value(),
            $this->minutes(),
            $this->integer('version'),
        );
    }

    /**
     * An end at 00:20 for a start at 23:30 is on the next day.
     */
    private function minutes(): int
    {
        return ($this->minuteOfDay('end') - $this->minuteOfDay('start') + 1440) % 1440;
    }

    private function minuteOfDay(string $field): int
    {
        [$hour, $minute] = explode(':', $this->string($field)->value());

        return (int) $hour * 60 + (int) $minute;
    }
}
