<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\Places\Data\ChangeLocationRefusal;
use App\Modules\Places\Data\LocationDetails;
use App\Modules\Places\Models\Location;
use App\Modules\Places\Queries\ListRoomIds;
use App\Modules\Schedule\Queries\ListFutureSessionIds;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class ChangeLocation
{
    public function __construct(
        private ListRoomIds $listRoomIds,
        private ListFutureSessionIds $listFutureSessionIds,
        private RecordChange $recordChange,
    ) {}

    /**
     * The history gets only the values that are different.
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $locationId, LocationDetails $details): void
    {
        try {
            DB::transaction(function () use ($userId, $locationId, $details): void {
                $location = Location::query()->lockForUpdate()->findOrFail($locationId);

                if ($location->version !== $details->version) {
                    throw new Refusal(ChangeLocationRefusal::LocationChanged);
                }

                $old = $location->toDetails()->toArray();
                $new = array_filter(
                    $details->toArray(),
                    fn (mixed $value, string $field): bool => $value !== $old[$field],
                    ARRAY_FILTER_USE_BOTH,
                );

                if ($new === []) {
                    return;
                }

                // The time of a session is in UTC, so its hour on the clock would change.
                if (array_key_exists('timeZone', $new)
                    && $this->listFutureSessionIds->get($this->listRoomIds->get($locationId)) !== []) {
                    throw new Refusal(ChangeLocationRefusal::HasSessions);
                }

                $location->fillDetails($details)->fill(['version' => $details->version + 1])->save();
                $this->recordChange->handle(
                    ChangeKind::Location,
                    $userId,
                    null,
                    ['locationId' => $locationId, ...array_intersect_key($old, $new)],
                    ['locationId' => $locationId, ...$new],
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(ChangeLocationRefusal::CodeTaken, ['code' => $details->invoiceCode]);
        }
    }
}
