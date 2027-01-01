<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Places\Queries\ListLocations;
use Database\Factories\Modules\Credits\Models\CreditBatchFactory;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Inertia\Support\SessionKey;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

pest()->extend(TestCase::class)->in('Architecture');

/**
 * The credits are valid at all locations that exist now.
 *
 * @param  array<string, mixed>  $batch  other values for the batch, for example its days
 */
function addCredits(User $member, int $credits, CreditKind $kind = CreditKind::Group, array $batch = []): void
{
    $locations = array_column(resolve(ListLocations::class)->get(), 'id');
    addCreditsAt($locations, $member, $credits, $kind, $batch);
}

/**
 * @param  list<int>  $locationIds
 * @param  array<string, mixed>  $batch
 */
function addCreditsAt(array $locationIds, User $member, int $credits, CreditKind $kind = CreditKind::Group, array $batch = []): void
{
    $purchase = PurchaseFactory::new()->validAt(...$locationIds)->createOne(['member_id' => $member->id]);
    $batch = CreditBatchFactory::new()->createOne(['purchase_id' => $purchase->id, 'kind' => $kind, ...$batch]);
    CreditEntryFactory::new()->create(['credit_batch_id' => $batch->id, 'amount' => $credits + 1]);
    CreditEntryFactory::new()->create([
        'credit_batch_id' => $batch->id,
        'type' => CreditEntryType::Used,
        'amount' => -1,
    ]);
}

function memberWithCredits(int $credits, CreditKind $kind = CreditKind::Group): User
{
    $member = User::factory()->createOne();
    addCredits($member, $credits, $kind);

    return $member;
}

/**
 * What the page of a booking sends.
 *
 * @return array<string, mixed>
 */
function bookingForm(int $spotId, int $version = 1, bool $sawInTime = true, int $sawHours = 12): array
{
    return ['spot_id' => $spotId, 'version' => $version, 'cancel_hours' => $sawHours, 'saw_in_time' => $sawInTime];
}

/**
 * Runs all tasks of the scheduler that have their time now, as the scheduler process does.
 */
function runScheduler(): void
{
    Artisan::call('schedule:run');
}

/**
 * Runs the jobs that wait, as the queue process does.
 *
 * @return list<Email> all emails that the application sent in this test
 */
function sentEmails(): array
{
    Artisan::call('queue:work', ['--stop-when-empty' => true]);

    return Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn ($message) => $message->getOriginalMessage())
        ->all();
}

/**
 * The address behind the button of an email.
 */
function linkIn(Email $email): string
{
    preg_match('/<a href="([^"]+)" class="button/', (string) $email->getHtmlBody(), $link);

    return html_entity_decode($link[1]);
}

/**
 * A different request saves its change at the moment when the next request starts to save.
 */
function saveFirst(Closure $change): void
{
    $isDone = false;
    Event::listen(TransactionBeginning::class, function () use ($change, &$isDone): void {
        if (! $isDone) {
            $isDone = true;
            $change();
        }
    });
}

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

                $response = $request();
                $flash = session()->get(SessionKey::FLASH_DATA);
                $message = match (true) {
                    $response->isServerError() => 'server error',
                    isset($flash['takenSpot']) => "{$flash['takenSpot']} is taken",
                    default => $flash['toast']['message'] ?? 'no message',
                };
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

/** For a browser test with a width of 360 pixels: the page does not scroll to the side. */
const FITS_ON_A_PHONE = 'document.documentElement.scrollWidth <= 360';

/**
 * @param  string  $name  the start of the email address of a person in the demo data, for example "ayu"
 */
function demoUser(string $name): User
{
    return User::query()->where('email', "{$name}@example.com")->sole();
}
