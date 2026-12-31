<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\Language;
use Carbon\CarbonImmutable;

/**
 * The state of the account, for the page of a member.
 */
final readonly class MemberAccount
{
    /**
     * @param  bool  $isInvited  true until the member sets the first password
     */
    public function __construct(
        public Language $language,
        public bool $isInvited,
        public ?CarbonImmutable $consentAt,
        public ?CarbonImmutable $memberSince,
    ) {}
}
