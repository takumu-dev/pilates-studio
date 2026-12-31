<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\Places\Data\RoomDetails;
use App\Modules\Places\Models\Location;
use App\Modules\Places\Models\Room;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

final readonly class MakeRoom
{
    public function __construct(private ChangeRoom $changeRoom) {}

    /**
     * @throws Refusal
     */
    public function handle(int $userId, int $locationId, RoomDetails $details): void
    {
        DB::transaction(function () use ($userId, $locationId, $details): void {
            $room = Room::query()->create([
                'location_id' => Location::query()->findOrFail($locationId)->id,
                'name' => $details->name,
                'rows' => $details->rows,
                'columns' => $details->columns,
                'version' => 1,
            ]);

            // It also checks the permission.
            $this->changeRoom->handle($userId, $room->id, $room->version, $details);
        });
    }
}
