<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

final readonly class MemberData
{
    /**
     * @param  string|null  $phone  null when the account is older than the field
     * @param  int|null  $homeLocationId  null until the member selects one
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?int $homeLocationId,
        public bool $isEmailConfirmed,
    ) {}
}
