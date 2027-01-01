<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Models\User;

/**
 * Two requests cannot change the bookings of one member at the same time when both start with this
 * lock. It stays until the end of the transaction of the caller. Other requests can still add rows
 * that name the member, for example a sale.
 */
final readonly class LockMember
{
    public function handle(int $memberId): void
    {
        User::query()->lock('for no key update')->findOrFail($memberId);
    }
}
