<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\Places\Models\Room;

/**
 * Until the end of the transaction, nobody can change the room map. More than one transaction can
 * hold it at the same time. Read the room map after this call.
 */
final readonly class HoldRoomMap
{
    public function handle(int $roomId): void
    {
        Room::query()->sharedLock()->findOrFail($roomId);
    }
}
