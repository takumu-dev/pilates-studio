<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * What a user can do. Each new page or action adds its case here, and a row in PermissionsTest.
 *
 * A route asks with ->can(Permission::SeeHistory). An action that belongs to one location asks
 * FindAccess with this location.
 */
enum Permission: string
{
    case ManageTeam = 'manage_team';
    case SeeHistory = 'see_history';
    case BookForSelf = 'book_for_self';

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return match ($this) {
            self::ManageTeam => [Role::Owner, Role::Manager],
            self::SeeHistory => [Role::Owner],
            self::BookForSelf => [Role::Member],
        };
    }
}
