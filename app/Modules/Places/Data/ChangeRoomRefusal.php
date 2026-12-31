<?php

declare(strict_types=1);

namespace App\Modules\Places\Data;

use App\Support\RefusalReason;

enum ChangeRoomRefusal: string implements RefusalReason
{
    case NotOwnLocation = 'places.refusals.not_own_location';
    case RoomChanged = 'places.refusals.room_changed';
    case SpotBooked = 'places.refusals.spot_booked';
}
