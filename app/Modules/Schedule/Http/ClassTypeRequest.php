<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Modules\Schedule\Data\ClassTypeDetails;
use App\Modules\Schedule\Models\ClassType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ClassTypeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(ClassType::class)->ignore($this->route('type'))],
            'minutes' => ['required', 'integer', 'between:'.GroupClassRequest::MIN_MINUTES.','.GroupClassRequest::MAX_MINUTES],
        ];
    }

    public function details(): ClassTypeDetails
    {
        return new ClassTypeDetails($this->string('name')->value(), $this->integer('minutes'));
    }
}
