<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\Booking\Queries\ListSpotsWithFutureBookings;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Data\ChangeRoomRefusal;
use App\Modules\Places\Data\RoomDetails;
use App\Modules\Places\Models\Room;
use App\Modules\Places\Models\Spot;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Saves the name and the room map. A spot stays the same spot when its position still has the same
 * kind. If not, it is removed, and old bookings keep it.
 */
final readonly class ChangeRoom
{
    public function __construct(
        private FindAccess $findAccess,
        private ListSpotsWithFutureBookings $listSpotsWithFutureBookings,
    ) {}

    /**
     * @param  int  $version  the version of the room that the user changed
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $roomId, int $version, RoomDetails $details): void
    {
        DB::transaction(function () use ($userId, $roomId, $version, $details): void {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);

            if (! $this->findAccess->get($userId)->may(Permission::ManageRooms, $room->location_id)) {
                throw new Refusal(ChangeRoomRefusal::NotOwnLocation);
            }

            if ($room->version !== $version) {
                throw new Refusal(ChangeRoomRefusal::RoomChanged);
            }

            [$kept, $removed] = $room->spots->partition(
                fn (Spot $spot): bool => array_any($details->spots, $spot->isSameSpot(...)),
            );
            $booked = $removed->whereIn('id', $this->listSpotsWithFutureBookings->get($roomId));

            if ($booked->isNotEmpty()) {
                throw new Refusal(ChangeRoomRefusal::SpotBooked, ['spots' => $booked->implode('label', ', ')]);
            }

            $room->update([
                'name' => $details->name,
                'rows' => $details->rows,
                'columns' => $details->columns,
                'version' => $version + 1,
            ]);

            foreach ($removed as $spot) {
                $spot->update(['removed_at' => now()]);
            }

            // Two spots can change their labels with each other, and a label is never used two times.
            foreach ($kept as $spot) {
                $spot->update(['label' => "~{$spot->id}"]);
            }

            foreach ($details->spots as $new) {
                $spot = $kept->first(fn (Spot $spot): bool => $spot->isSameSpot($new))
                    ?? new Spot(['room_id' => $roomId]);
                $spot->fill([
                    'kind' => $new->kind,
                    'label' => $new->label,
                    'row' => $new->row,
                    'column' => $new->column,
                ])->save();
            }
        });
    }
}
