<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

final readonly class Invitation
{
    /**
     * @param  list<Role>  $roles
     * @param  list<int>  $locationIds
     */
    public function __construct(
        public string $name,
        public string $email,
        public array $roles,
        public array $locationIds,
    ) {}
}
