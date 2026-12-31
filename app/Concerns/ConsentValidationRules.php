<?php

declare(strict_types=1);

namespace App\Concerns;

trait ConsentValidationRules
{
    /**
     * The box is empty at the start, and the person must select it.
     *
     * @return list<string>
     */
    protected function consentRules(): array
    {
        return ['required', 'accepted'];
    }
}
