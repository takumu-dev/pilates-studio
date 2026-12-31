<?php

declare(strict_types=1);

namespace Database\Seeders\Modules;

use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Places\Queries\ListLocations;
use App\Modules\Sales\Queries\ListPurchaseIds;
use App\Modules\Schedule\Queries\ListSessions;
use App\Support\Refusal;
use Illuminate\Database\Seeder;

final class BookingSeeder extends Seeder
{
    /**
     * @throws Refusal
     */
    public function run(): void
    {
        $this->callOnce([CreditsSeeder::class, ScheduleSeeder::class]);

        $location = resolve(ListLocations::class)->get()[0];
        $tomorrow = resolve(FindLocalDay::class)->get($location->id)->addDays(1);
        $session = resolve(ListSessions::class)->get($location->id, $tomorrow)[0]->session;
        $spots = resolve(FindRoom::class)->get($session->roomId)->spots;
        $members = User::query()->where('email', '!=', 'test@example.com')->orderBy('id')->get()
            ->filter(fn (User $user): bool => resolve(ListPurchaseIds::class)->get($user->id) !== [])
            ->values();

        // The first session of tomorrow is almost full: R1, R2, R4, R6 and M1 are taken.
        foreach ([0, 1, 3, 5, 8] as $number => $spot) {
            resolve(BookSpot::class)->handle($session->id, $session->version, $spots[$spot]->id, $members[$number]->id);
        }
    }
}
