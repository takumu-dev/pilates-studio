<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * One person can have more than one role. The order is from the most rights to the fewest.
 */
enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case FrontDesk = 'front_desk';
    case Instructor = 'instructor';
    case Member = 'member';

    /**
     * The people who work in the studio. The owner and the managers select these roles, and a
     * member gets the role with the account.
     */
    public function isInTeam(): bool
    {
        return $this !== self::Member;
    }

    /**
     * These users can change money and rights, so a stolen password must not be sufficient.
     */
    public function needsTwoFactor(): bool
    {
        return $this === self::Owner || $this === self::Manager;
    }
}
