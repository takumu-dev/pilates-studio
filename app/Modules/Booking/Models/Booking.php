<?php

declare(strict_types=1);

namespace App\Modules\Booking\Models;

use App\Modules\Booking\Data\BookingState;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $session_id
 * @property int $spot_id
 * @property int $member_id
 * @property BookingState $state
 * @property int $credit_entry_id the used credit that paid for the booking
 * @property int $cancel_hours the time limit from the time of the booking
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by_id
 */
#[Fillable([
    'session_id', 'spot_id', 'member_id', 'state', 'credit_entry_id', 'cancel_hours', 'cancelled_at', 'cancelled_by_id',
])]
final class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'state' => BookingState::class,
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
