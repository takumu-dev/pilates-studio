<?php

declare(strict_types=1);

namespace App\Modules\Messages\Data;

use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * An email with a link that works for a limited time, and only for the owner of one address.
 */
final readonly class LinkMessage implements Message
{
    private CarbonImmutable $expiresAt;

    public function __construct(
        private MessageKind $kind,
        #[SensitiveParameter] private string $link,
        private string $address,
        int $minutes,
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
        $now = CarbonImmutable::now();

        return [
            'minutes' => (int) ceil($now->diffInMinutes($this->expiresAt)),
            'days' => (int) ceil($now->diffInDays($this->expiresAt)),
        ];
    }

    #[\Override]
    public function link(): string
    {
        return $this->link;
    }

    #[\Override]
    public function isUseful(string $address): bool
    {
        return $address === $this->address && $this->expiresAt->isFuture();
    }
}
