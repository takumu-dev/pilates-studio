<?php

declare(strict_types=1);

namespace App\Modules\Places\Queries;

use App\Modules\Places\Data\Place;
use App\Modules\Places\Data\RoomSummary;
use App\Modules\Places\Data\SpotKind;
use App\Modules\Places\Models\Location;
use App\Modules\Places\Models\Room;
use Carbon\CarbonImmutable;

final readonly class ListPlaces
{
    /**
     * @return list<Place>
     */
    public function get(): array
    {
        return array_values(Location::query()->with('rooms.spots')->orderBy('id')->get()
            ->map(fn (Location $location): Place => new Place(
                $location->id,
                $location->toDetails(),
                $location->localDay(CarbonImmutable::now()),
                array_values($location->rooms->map(fn (Room $room): RoomSummary => new RoomSummary(
                    $room->id,
                    $room->name,
                    $room->spots->where('kind', SpotKind::Reformer)->count(),
                    $room->spots->where('kind', SpotKind::Mat)->count(),
                ))->all()),
            ))->all());
    }
}
