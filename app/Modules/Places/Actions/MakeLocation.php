<?php

declare(strict_types=1);

namespace App\Modules\Places\Actions;

use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\Places\Data\ChangeLocationRefusal;
use App\Modules\Places\Data\LocationDetails;
use App\Modules\Places\Models\Location;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class MakeLocation
{
    public function __construct(private RecordChange $recordChange) {}

    /**
     * @throws Refusal
     */
    public function handle(int $userId, LocationDetails $details): void
    {
        try {
            DB::transaction(function () use ($userId, $details): void {
                $location = new Location;
                $location->fillDetails($details)->save();

                $this->recordChange->handle(
                    ChangeKind::Location,
                    $userId,
                    null,
                    ['locationId' => $location->id],
                    ['locationId' => $location->id, ...$details->toArray()],
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw new Refusal(ChangeLocationRefusal::CodeTaken, ['code' => $details->invoiceCode]);
        }
    }
}
