<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Models\Room;

final readonly class ListRoomIds
{
    /**
     * @return list<int>
     */
    public function get(int $locationId): array
    {
        return array_values(Room::query()
            ->where('location_id', $locationId)
            ->orderBy('id')
            ->get()
            ->map(fn (Room $room): int => $room->id)
            ->all());
    }
}
