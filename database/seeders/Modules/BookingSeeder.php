<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Data\BookingState;
use App\Modules\Booking\Data\CancelReason;
use App\Modules\Booking\Data\SeenLimit;
use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Queries\ListMemberCredits;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Queries\ListSessions;
use App\Support\Refusal;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\Seeder;

final class BookingSeeder extends Seeder
{
    /**
     * @throws Refusal
     */
    public function run(): void
    {
        $this->callOnce([SalesSeeder::class, ScheduleSeeder::class]);

        $this->fillFirstSession();
        $this->fillSessionOfToday();
        $this->bookForSriDewi();
    }

    /**
     * The first session of tomorrow is almost full: R1, R2, R4, R6 and M1 are taken.
     *
     * @throws Refusal
     */
    private function fillFirstSession(): void
    {
        $members = User::query()->whereNotIn('email', ['test@example.com', 'sri.dewi@example.com'])->orderBy('id')->get()
            ->filter(fn (User $user): bool => resolve(ListMemberCredits::class)->get([$user->id])[$user->id] !== [])
            ->values();

        foreach ([0, 1, 3, 5, 8] as $number => $spot) {
            $this->book($members[$number]->id, $this->session(1, 0), $spot);
        }
    }

    /**
     * Six members have a spot in the first session of today: R1, R2, R4, R6, R7 and M1. Nobody
     * recorded yet who came. The session can be in the past, so nobody can book it now.
     */
    private function fillSessionOfToday(): void
    {
        $session = $this->session(0, 0);
        $spots = resolve(FindRoom::class)->get($session->roomId)->spots;
        $names = ['Putri Maharani', 'Siti Rahmawati', 'Maya Kusuma', 'Nadia Permata', 'Lina Wibowo', 'Rina Hartono'];

        foreach ([0, 1, 3, 5, 6, 8] as $number => $spot) {
            BookingFactory::new()->createOne([
                'session_id' => $session->id,
                'spot_id' => $spots[$spot]->id,
                'member_id' => User::factory()->createOne(['name' => $names[$number]])->id,
            ]);
        }
    }

    /**
     * This member has a booking in each state.
     *
     * @throws Refusal
     */
    private function bookForSriDewi(): void
    {
        $memberId = User::query()->where('email', 'sri.dewi@example.com')->sole()->id;
        $next = $this->session(2, 0);
        $spots = resolve(FindRoom::class)->get($next->roomId)->spots;

        $this->book($memberId, $next, 4);
        $this->book($memberId, $this->session(4, 1), 2);
        $cancelled = $this->book($memberId, $this->session(5, 0), 2);
        resolve(CancelBooking::class)->handle($memberId, $cancelled, CancelReason::Member, expectsCredit: true);

        $batchId = resolve(ListMemberCredits::class)->get([$memberId])[$memberId][0]->id;

        foreach ([
            BookingState::Attended, BookingState::NoShow, BookingState::Attended,
            BookingState::CancelledLate, BookingState::CancelledByStudio,
        ] as $number => $state) {
            $used = CreditEntryFactory::new()->createOne([
                'credit_batch_id' => $batchId, 'type' => CreditEntryType::Used, 'amount' => -1,
            ]);

            if ($state === BookingState::CancelledByStudio) {
                CreditEntryFactory::new()->createOne([
                    'credit_batch_id' => $batchId, 'type' => CreditEntryType::Returned, 'returns_entry_id' => $used->id,
                ]);
            }

            BookingFactory::new()->createOne([
                'session_id' => SessionFactory::new()->createOne([
                    'room_id' => $next->roomId,
                    'class_type_id' => $next->classTypeId,
                    'instructor_id' => $next->instructorId,
                    'starts_at' => $next->startsAt->subDays(14 + $number * 3),
                ]),
                'spot_id' => $spots[$number]->id,
                'member_id' => $memberId,
                'state' => $state,
                'credit_entry_id' => $used->id,
            ]);
        }
    }

    /**
     * @param  int  $days  after today
     */
    private function session(int $days, int $number): SessionData
    {
        $location = resolve(ListLocations::class)->get()[0];
        $day = resolve(FindLocalDay::class)->get($location->id)->addDays($days);

        return resolve(ListSessions::class)->get($location->id, $day)[$number]->session;
    }

    /**
     * @throws Refusal
     */
    private function book(int $memberId, SessionData $session, int $spot): int
    {
        $spotId = resolve(FindRoom::class)->get($session->roomId)->spots[$spot]->id;

        return resolve(BookSpot::class)->handle($memberId, $memberId, $session->id, $spotId, $session->version, new SeenLimit(12, isInTime: false));
    }
}
