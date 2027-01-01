<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Data\BookingSettings;
use App\Modules\Booking\Data\SaveBookingSettingsRefusal;
use App\Modules\Booking\Models\Settings;
use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * A new time limit is only for new bookings. The present bookings keep their limit.
 */
final readonly class SaveBookingSettings
{
    public function __construct(private RecordChange $recordChange) {}

    /**
     * @throws Refusal
     */
    public function handle(int $userId, BookingSettings $new): void
    {
        DB::transaction(function () use ($userId, $new): void {
            $settings = Settings::query()->lockForUpdate()->sole();
            $old = $settings->toData();

            if ($settings->version !== $new->version) {
                throw new Refusal(SaveBookingSettingsRefusal::SettingsChanged);
            }

            if ($old->values() === $new->values()) {
                return;
            }

            $settings->update([
                'cancel_hours' => $new->cancelHours,
                'days_ahead' => $new->daysAhead,
                'version' => $new->version + 1,
            ]);
            $this->recordChange->handle(ChangeKind::BookingSettings, $userId, null, $old->values(), $new->values());
        });
    }
}
