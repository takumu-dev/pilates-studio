<?php

declare(strict_types=1);

namespace App\Modules\Messages\Data;

use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * An email with a link that works for a limited time.
 */
final readonly class LinkMessage implements Message
{
    private CarbonImmutable $expiresAt;

    public function __construct(
        private MessageKind $kind,
        #[SensitiveParameter] private string $link,
        private int $minutes,
    ) {
        $this->expiresAt = CarbonImmutable::now()->addMinutes($minutes);
    }

    #[\Override]
    public function kind(): MessageKind
    {
        return $this->kind;
    }

    #[\Override]
    public function values(): array
    {
        return ['minutes' => $this->minutes];
    }

    #[\Override]
    public function link(): string
    {
        return $this->link;
    }

    #[\Override]
    public function expiresAt(): CarbonImmutable
    {
        return $this->expiresAt;
    }
}
