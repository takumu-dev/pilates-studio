<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum ChangeRolesRefusal: string implements RefusalReason
{
    case OnlyOwnerForManagers = 'people.refusals.only_owner_for_managers';
    case NotOwnLocation = 'people.refusals.not_own_location';
    case WorksElsewhere = 'people.refusals.works_elsewhere';
    case NoLocation = 'people.refusals.no_location';
    case LastOwner = 'people.refusals.last_owner';
}
