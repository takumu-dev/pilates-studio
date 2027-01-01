<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Data\BookingState;
use App\Support\Language;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Email;

// The class starts on 15 January at 08.00 in Jakarta, so the reminder goes out on 14 January at 08.00.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->room = RoomFactory::new()->createOne([
        'location_id' => LocationFactory::new()->createOne(['name' => 'Kemang'])->id,
    ])->id;
    $this->session = SessionFactory::new()->createOne([
        'room_id' => $this->room,
        'class_type_id' => ClassTypeFactory::new()->createOne(['name' => 'Reformer Basic'])->id,
        'starts_at' => '2027-01-15 01:00:00',
    ])->id;
    $this->spot = SpotFactory::new()->createOne(['room_id' => $this->room, 'label' => 'R3'])->id;
    $this->member = User::factory()->createOne();
});

/**
 * @param  array<string, mixed>  $values
 */
function bookedClass(array $values = []): int
{
    return BookingFactory::new()->createOne([
        'session_id' => test()->session,
        'spot_id' => test()->spot,
        'member_id' => test()->member->id,
        ...$values,
    ])->id;
}

/**
 * @return list<string> the addresses that got a reminder
 */
function reminded(): array
{
    return array_values(array_map(
        fn (Email $email): string => $email->getTo()[0]->getAddress(),
        array_filter(sentEmails(), fn (Email $email): bool => str_starts_with((string) $email->getSubject(), 'Pengingat: ')),
    ));
}

test('the reminder goes out one day before the session, and not earlier', function () {
    bookedClass();

    $this->travelTo('2027-01-14 00:55:00');
    runScheduler();
    expect(reminded())->toBe([]);

    $this->travelTo('2027-01-14 01:00:00');
    runScheduler();
    expect(reminded())->toBe([$this->member->email]);
});

test('the reminder is in the language of the member, with the time at the location', function (Language $language, string $subject, string $text) {
    $this->member->update(['language' => $language]);
    $booking = bookedClass();

    $this->travelTo('2027-01-14 01:00:00');
    runScheduler();

    [$email] = sentEmails();
    expect($email->getSubject())->toBe($subject)
        ->and($email->getTextBody())->toContain($text)
        ->and(linkIn($email))->toBe(route('bookings.show', $booking));
})->with([
    [
        Language::Indonesian,
        'Pengingat: Reformer Basic, Jumat, 15 Januari, 08.00 WIB',
        'Jangan lupa sesi Anda: Reformer Basic, Jumat, 15 Januari, pukul 08.00 WIB, di Kemang. Tempat Anda R3. '
            .'Batalkan paling lambat Kamis, 14 Januari, 20.00 WIB supaya kredit kembali.',
    ],
    [
        Language::English,
        'Reminder: Reformer Basic, Friday, January 15, 08:00 WIB',
        'Do not forget your session: Reformer Basic on Friday, January 15 at 08:00 WIB, at Kemang. Your spot is R3. '
            .'You get your credit back if you cancel until Thursday, January 14, 20:00 WIB.',
    ],
]);

test('the reminder goes out one time when its task runs again', function () {
    bookedClass();

    foreach (['2027-01-14 01:00:00', '2027-01-14 01:00:30', '2027-01-14 01:05:00', '2027-01-14 20:00:00'] as $time) {
        $this->travelTo($time);
        runScheduler();
    }

    expect(reminded())->toBe([$this->member->email]);
});

test('a late task still sends the reminder until the start of the session', function (string $time, int $count) {
    bookedClass();

    $this->travelTo($time);
    runScheduler();

    expect(reminded())->toHaveCount($count);
})->with([
    'hours late' => ['2027-01-14 20:00:00', 1],
    'before the start' => ['2027-01-15 00:55:00', 1],
    'at the start' => ['2027-01-15 01:00:00', 0],
]);

test('there is no reminder for a booking that is made less than one day before the session', function (string $madeAt, int $count) {
    $this->travelTo($madeAt);
    bookedClass();

    $this->travelTo('2027-01-14 01:05:00');
    runScheduler();
    $this->travelTo('2027-01-14 20:00:00');
    runScheduler();

    expect(reminded())->toHaveCount($count);
})->with([
    'exactly one day' => ['2027-01-14 01:00:00', 1],
    'one second less' => ['2027-01-14 01:00:01', 0],
]);

test('only an active booking gets a reminder', function (BookingState $state) {
    bookedClass(['state' => $state]);

    $this->travelTo('2027-01-14 01:00:00');
    runScheduler();

    expect(reminded())->toBe([]);
})->with([BookingState::CancelledInTime, BookingState::CancelledLate, BookingState::CancelledByStudio]);

test('a member who cancelled and booked the same session again gets one reminder', function () {
    bookedClass(['state' => BookingState::CancelledInTime]);
    bookedClass();

    $this->travelTo('2027-01-14 01:00:00');
    runScheduler();

    expect(reminded())->toBe([$this->member->email]);
});

test('a cancel at the same moment as the task stops the reminder', function (Closure $runTask) {
    $booking = bookedClass();
    $this->travelTo('2027-01-14 01:00:00');
    $cancel = fn () => $this->actingAs($this->member)
        ->post("/bookings/{$booking}/cancel", ['expects_credit' => true])
        ->assertInertiaFlash('toast.type', 'success');

    $runTask($cancel);

    expect(array_map(fn (Email $email) => $email->getSubject(), sentEmails()))
        ->toBe(['Booking dibatalkan: Reformer Basic, Jumat, 15 Januari']);
})->with([
    'after the task found the booking' => [function (Closure $cancel) {
        saveFirst($cancel);
        runScheduler();
    }],
    'while the reminder waits in the queue' => [function (Closure $cancel) {
        runScheduler();
        $cancel();
    }],
]);

test('a cancelled session gives no reminder', function () {
    bookedClass();
    DB::table('sessions')->update(['cancelled_at' => now()]);

    $this->travelTo('2027-01-14 01:00:00');
    runScheduler();

    expect(reminded())->toBe([]);
});

test('each member of a session gets a reminder, and a member gets one for each session', function () {
    bookedClass();
    bookedClass([
        'member_id' => User::factory()->createOne(['email' => 'sari@example.com'])->id,
        'spot_id' => SpotFactory::new()->createOne(['room_id' => $this->room, 'column' => 2])->id,
    ]);
    bookedClass(['session_id' => SessionFactory::new()->createOne(['room_id' => $this->room, 'starts_at' => '2027-01-15 03:00:00'])->id]);

    $this->travelTo('2027-01-14 03:00:00');
    runScheduler();

    expect(reminded())->toEqualCanonicalizing([$this->member->email, $this->member->email, 'sari@example.com']);
});
