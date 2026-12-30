<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

use App\Support\RefusalReason;

enum AddPersonToTeamRefusal: string implements RefusalReason
{
    case AlreadyInTeam = 'people.refusals.already_in_team';
    case EmailNotConfirmed = 'people.refusals.email_not_confirmed';
}
