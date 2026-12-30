<?php

declare(strict_types=1);

use App\Models\User;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Page;

// Both tests are in this file, so that they do not run at the same time: PostgreSQL permits 100
// connections.

/**
 * Sends the requests at the same time. Each request has its own process and its own connection.
 *
 * @param  list<Closure>  $requests
 * @return array<string, int> how many times each message came back
 */
function sendTogether(array $requests): array
{
    $folder = storage_path('framework/testing/'.uniqid('together', true));
    File::makeDirectory($folder);
    DB::disconnect();
    $processes = [];

    foreach ($requests as $number => $request) {
        $process = pcntl_fork();

        if ($process === 0) {
            try {
                DB::select('select 1');
                touch("{$folder}/ready-{$number}");

                while (! file_exists("{$folder}/start")) {
                    usleep(100);
                    clearstatcache();
                }

                $request();
                $message = session()->get(SessionKey::FLASH_DATA)['toast']['message'] ?? 'no message';
            } catch (Throwable $error) {
                $message = $error->getMessage();
            }

            file_put_contents("{$folder}/message-{$number}", $message);
            // A normal exit runs the end of the test run a second time.
            posix_kill(getmypid(), SIGKILL);
        }

        $processes[] = $process;
    }

    $end = microtime(true) + 20;

    while (count(File::glob("{$folder}/ready-*")) < count($requests) && microtime(true) < $end) {
        usleep(1000);
    }

    $ready = count(File::glob("{$folder}/ready-*"));
    touch("{$folder}/start");

    foreach ($processes as $process) {
        pcntl_waitpid($process, $status);
    }

    $messages = array_count_values(array_map(File::get(...), File::glob("{$folder}/message-*")));
    File::deleteDirectory($folder);

    expect($ready)->toBe(count($requests));

    return $messages;
}

function memberWithOneCredit(): User
{
    $member = User::factory()->create();
    CreditEntryFactory::new()->create([
        'credit_batch_id' => CreditBatchFactory::new()->create([
            'purchase_id' => PurchaseFactory::new()->create(['member_id' => $member->id])->id,
        ])->id,
    ]);

    return $member;
}

beforeEach(function () {
    // The other connections see only data that is saved. The next test then gets a new database.
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
});

test('50 requests at the same time for one spot give 1 booking and 1 used credit', function () {
    $room = RoomFactory::new()->create();
    $spot = SpotFactory::new()->create(['room_id' => $room->id, 'label' => 'R7']);
    $session = SessionFactory::new()->create(['room_id' => $room->id]);
    $members = array_map(memberWithOneCredit(...), array_fill(0, 50, null));

    $messages = sendTogether(array_map(
        fn (User $member) => fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]),
        $members,
    ));

    expect($messages)->toEqualCanonicalizing([
        'You booked spot R7.' => 1,
        'A different member just booked R7. You did not use a credit. Choose a different spot.' => 49,
    ]);

    $bookings = 0;
    $credits = 0;

    foreach ($members as $member) {
        $this->actingAs($member)->get(route('bookings.create', $session->id))->assertInertia(
            function (Page $page) use ($spot, &$bookings, &$credits) {
                $page->where('takenSpotIds', [$spot->id])->etc();
                $bookings += $page->toArray()['props']['ownSpotId'] === $spot->id ? 1 : 0;
                $credits += $page->toArray()['props']['credits'];
            },
        );
    }

    expect($bookings)->toBe(1)->and($credits)->toBe(49);
});

test('10 bookings at the same time with one credit give 1 booking, and the balance is not less than zero', function () {
    $member = memberWithOneCredit();
    $requests = [];

    foreach (range(1, 10) as $number) {
        $room = RoomFactory::new()->create();
        $spot = SpotFactory::new()->create(['room_id' => $room->id]);
        $session = SessionFactory::new()->create(['room_id' => $room->id]);
        $requests[] = fn () => $this->actingAs($member)
            ->post(route('bookings.store', $session->id), ['spot_id' => $spot->id]);
    }

    expect(sendTogether($requests))->toEqualCanonicalizing([
        'You booked spot R1.' => 1,
        'You have no group credit left.' => 9,
    ]);

    $this->actingAs($member)->get(route('bookings.create', $session->id))
        ->assertInertia(fn (Page $page) => $page->where('credits', 0));
});
