<?php

declare(strict_types=1);

namespace App\Modules\Booking\Models;

use App\Modules\Booking\Data\BookingState;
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
 */
#[Fillable(['session_id', 'spot_id', 'member_id', 'state'])]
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
        ];
    }
}
