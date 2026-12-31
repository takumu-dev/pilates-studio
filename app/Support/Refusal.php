<?php

declare(strict_types=1);

namespace App\Support;

use DomainException;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * An action throws this when a rule does not permit the request. The transaction undoes all
 * changes, and the user gets the reason on the same page with new data.
 */
final class Refusal extends DomainException implements ShouldntReport
{
    /**
     * @param  array<string, string|int>  $values  the values for the text
     * @param  array<string, mixed>  $details  what the page shows in place of the text
     */
    public function __construct(
        public readonly RefusalReason $reason,
        public readonly array $values = [],
        public readonly array $details = [],
    ) {
        parent::__construct((string) $reason->value);
    }

    public function render(): RedirectResponse
    {
        Inertia::flash($this->details === [] ? ['toast' => [
            'type' => 'error',
            'message' => __($this->getMessage(), $this->values),
        ]] : $this->details);

        return back();
    }
}
