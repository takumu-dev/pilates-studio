<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use Carbon\CarbonImmutable;

final readonly class ConsentData
{
    public function __construct(
        public int $privacyVersion,
        public CarbonImmutable $givenAt,
    ) {}

    public function isCurrent(): bool
    {
        return $this->privacyVersion >= PrivacyText::VERSION;
    }
}
