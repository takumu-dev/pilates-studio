<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Modules\People\Data\PrivacyText;
use Closure;
use Illuminate\Support\Facades\Lang;

trait ConsentValidationRules
{
    /**
     * The box is empty at the start, and the person must select it. The page then sends the version
     * that the person saw, so the application never saves a consent to a text that is newer.
     *
     * @return list<Closure|string>
     */
    protected function consentRules(): array
    {
        return ['required', function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_numeric($value) || (int) $value !== PrivacyText::VERSION) {
                $fail(Lang::string('people.consent.necessary'));
            }
        }];
    }
}
