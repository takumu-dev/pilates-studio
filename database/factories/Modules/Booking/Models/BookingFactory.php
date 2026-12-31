<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Booking\Models;

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Models\Booking;
use App\Modules\Credits\Data\CreditEntryType;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
final class BookingFactory extends Factory
{
    #[\Override]
    protected $model = Booking::class;

    /**
     * @return array<model-property<Booking>, mixed>
     */
    #[\Override]
    public function definition(): array
    {
        return [
            'session_id' => SessionFactory::new(),
            'spot_id' => SpotFactory::new(),
            'member_id' => User::factory(),
            'state' => BookingState::Booked,
            // The member bought this one credit, so the member has no other credit from it.
            'credit_entry_id' => function (array $booking): int {
                $purchase = PurchaseFactory::new()->createOne(['member_id' => $booking['member_id']]);
                $batch = CreditBatchFactory::new()->createOne(['purchase_id' => $purchase->id]);
                CreditEntryFactory::new()->createOne(['credit_batch_id' => $batch->id]);

                return CreditEntryFactory::new()->createOne([
                    'credit_batch_id' => $batch->id,
                    'type' => CreditEntryType::Used,
                    'amount' => -1,
                ])->id;
            },
            'cancel_hours' => 12,
            'cancelled_at' => fn (array $booking) => in_array($booking['state'], [
                BookingState::CancelledInTime, BookingState::CancelledLate, BookingState::CancelledByStudio,
            ], true) ? now() : null,
        ];
    }
}
