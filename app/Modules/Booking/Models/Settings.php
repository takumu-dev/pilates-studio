<?php

declare(strict_types=1);

namespace App\Modules\Booking\Models;

use App\Modules\Booking\Data\BookingSettings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The table always has one row.
 *
 * @property int $cancel_hours
 * @property int $days_ahead
 * @property int $version
 */
#[Table('booking_settings')]
#[Fillable(['cancel_hours', 'days_ahead', 'version'])]
final class Settings extends Model
{
    public function toData(): BookingSettings
    {
        return new BookingSettings($this->cancel_hours, $this->days_ahead, $this->version);
    }
}
