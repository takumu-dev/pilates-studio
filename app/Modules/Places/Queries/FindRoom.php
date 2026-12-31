<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Data\RoomData;
use App\Modules\Places\Data\SpotData;
use App\Modules\Places\Models\Room;
use App\Modules\Places\Models\Spot;

final readonly class FindRoom
{
    public function get(int $roomId): RoomData
    {
        $room = Room::query()->with(['location', 'spots'])->findOrFail($roomId);

        return new RoomData(
            $room->id,
            $room->name,
            $room->location->toData(),
            $room->rows,
            $room->columns,
            $room->version,
            array_values($room->spots->map(fn (Spot $spot): SpotData => new SpotData(
                $spot->id,
                $spot->kind,
                $spot->label,
                $spot->row,
                $spot->column,
            ))->all()),
        );
    }
}
