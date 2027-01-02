<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Booking\Actions\CancelBooking;
use App\Modules\Booking\Data\CancelReason;
use App\Modules\People\Data\Role;
use App\Modules\Places\Data\TimeZone;
use App\Support\Language;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Support\Facades\DB;

// The class starts on 15 January at 01.00 UTC. The time limit is 12 hours before it.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->location = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $room = RoomFactory::new()->createOne(['location_id' => $this->location])->id;
    $this->spot = SpotFactory::new()->createOne(['room_id' => $room, 'label' => 'R3'])->id;
    $this->session = SessionFactory::new()->createOne([
        'room_id' => $room,
        'class_type_id' => ClassTypeFactory::new()->createOne(['name' => 'Reformer Basic'])->id,
        'starts_at' => '2027-01-15 01:00:00',
    ])->id;
    $this->member = memberWithCredits(3);
});

/**
 * @return int the number of the booking
 */
function bookR3(bool $sawInTime = true): int
{
    test()->actingAs(test()->member)
        ->post('/sessions/'.test()->session.'/bookings', bookingForm(test()->spot, sawInTime: $sawInTime))
        ->assertRedirectContains('/bookings/');

    return test()->get('/bookings')->inertiaProps('bookings.0.id');
}

function cancelR3(int $booking, bool $expectsCredit = true): void
{
    test()->actingAs(test()->member)->post("/bookings/{$booking}/cancel", ['expects_credit' => $expectsCredit])
        ->assertInertiaFlash('toast.type', 'success');
}

test('a booking sends an email with the class, the time at the location, the spot and the time limit', function (Language $language, string $subject, string $text) {
    $this->member->update(['language' => $language]);

    $booking = bookR3();

    [$email] = sentEmails();
    expect($email->getTo()[0]->toString())->toBe($this->member->email)
        ->and($email->getSubject())->toBe($subject)
        ->and($email->getTextBody())->toContain($text)
        ->and($email->getHtmlBody())->toContain($text)
        ->and(linkIn($email))->toBe(route('bookings.show', $booking));
    $this->get(linkIn($email))->assertOk();
})->with([
    'Indonesian' => [
        Language::Indonesian,
        'Booking berhasil: Reformer Basic, Jumat, 15 Januari',
        'Anda punya tempat R3 di Reformer Basic: Jumat, 15 Januari, pukul 08.00 WIB, di Kemang. '
            .'Kredit kembali jika batal sampai Kamis, 14 Januari, 20.00 WIB.',
    ],
    'English' => [
        Language::English,
        'Booked: Reformer Basic, Friday, January 15',
        'You have spot R3 in Reformer Basic on Friday, January 15 at 08:00 WIB, at Kemang. '
            .'The credit returns if you cancel until Thursday, January 14, 20:00 WIB.',
    ],
]);

test('the times in the emails are in the time zone of the location', function (TimeZone $timeZone, string $start, string $limit) {
    DB::table('locations')->update(['time_zone' => $timeZone]);

    $booking = bookR3();
    sentEmails();
    cancelR3($booking);

    [$booked, $cancelled] = sentEmails();
    expect($booked->getTextBody())->toContain($start)->toContain($limit)
        ->and($cancelled->getTextBody())->toContain($start);
})->with([
    [TimeZone::Western, 'Jumat, 15 Januari, pukul 08.00 WIB', 'Kamis, 14 Januari, 20.00 WIB'],
    [TimeZone::Central, 'Jumat, 15 Januari, pukul 09.00 WITA', 'Kamis, 14 Januari, 21.00 WITA'],
    [TimeZone::Eastern, 'Jumat, 15 Januari, pukul 10.00 WIT', 'Kamis, 14 Januari, 22.00 WIT'],
]);

test('the day in an email is the day at the location, also around midnight', function (string $startsAt, string $text) {
    DB::table('sessions')->update(['starts_at' => $startsAt, 'ends_at' => '2027-01-14 18:00:00']);

    bookR3();

    expect(sentEmails()[0]->getTextBody())->toContain($text);
})->with([
    'the last minute of the day' => ['2027-01-14 16:59:00', 'Kamis, 14 Januari, pukul 23.59 WIB'],
    'the first minute, with a different day in UTC' => ['2027-01-14 17:00:00', 'Jumat, 15 Januari, pukul 00.00 WIB'],
]);

test('the email about a booking after the time limit says that a cancel does not return the credit', function () {
    $this->travelTo('2027-01-14 13:00:01');

    bookR3(sawInTime: false);

    expect(sentEmails()[0]->getTextBody())->toContain('Kredit tidak kembali jika batal.')->not->toContain('Kredit kembali');
});

test('the email about a cancel says what happened to the credit', function (string $time, bool $isInTime, Language $language, string $subject, string $text) {
    $this->member->update(['language' => $language]);
    $booking = bookR3();
    sentEmails();
    $this->travelTo($time);

    cancelR3($booking, $isInTime);

    [, $email] = sentEmails();
    expect($email->getTo()[0]->toString())->toBe($this->member->email)
        ->and($email->getSubject())->toBe($subject)
        ->and($email->getTextBody())->toContain('R3')->toContain($text);
    $this->get(linkIn($email))->assertRedirect('/bookings?show=old');
})->with([
    'in time, Indonesian' => [
        '2027-01-14 13:00:00', true, Language::Indonesian,
        'Booking dibatalkan: Reformer Basic, Jumat, 15 Januari',
        'Pembatalan ini tepat waktu, jadi kredit Anda kembali.',
    ],
    'in time, English' => [
        '2027-01-14 13:00:00', true, Language::English,
        'Booking cancelled: Reformer Basic, Friday, January 15',
        'The cancel was in time, so your credit returned.',
    ],
    'late, Indonesian' => [
        '2027-01-14 13:00:01', false, Language::Indonesian,
        'Booking dibatalkan: Reformer Basic, Jumat, 15 Januari',
        'Pembatalan ini melewati batas waktu, jadi kredit Anda hangus.',
    ],
    'late, English' => [
        '2027-01-14 13:00:01', false, Language::English,
        'Booking cancelled: Reformer Basic, Friday, January 15',
        'The cancel was after the time limit, so your credit is lost.',
    ],
]);

test('when staff book and cancel for a member, the emails go to the member in the language of the member', function () {
    $this->member->update(['language' => Language::English]);
    $staff = User::factory()->withRoles(Role::FrontDesk, $this->location)->createOne(['language' => Language::Indonesian]);

    $this->actingAs($staff)->post("/sessions/{$this->session}/member-bookings", [
        ...bookingForm($this->spot), 'member_id' => $this->member->id,
    ]);
    sentEmails();
    $booking = $this->get("/members/{$this->member->id}")->inertiaProps('bookings.0.id');
    $this->post("/member-bookings/{$booking}/cancel", ['expects_credit' => true]);

    [$booked, $cancelled] = sentEmails();
    expect($booked->getTo()[0]->toString())->toBe($this->member->email)
        ->and($booked->getSubject())->toStartWith('Booked: ')
        ->and($cancelled->getTo()[0]->toString())->toBe($this->member->email)
        ->and($cancelled->getSubject())->toStartWith('Booking cancelled: ');
});

test('a cancel by the studio does not say that the member cancelled', function () {
    $staff = User::factory()->withRoles(Role::FrontDesk, $this->location)->createOne();
    $booking = bookR3();
    sentEmails();

    resolve(CancelBooking::class)->handle($staff->id, $booking, CancelReason::Studio, expectsCredit: true);

    expect(sentEmails())->toHaveCount(1);
});

test('a refused booking or cancel sends no email', function () {
    $booking = bookR3();
    sentEmails();
    cancelR3($booking);
    expect(sentEmails())->toHaveCount(2);

    $this->post("/bookings/{$booking}/cancel", ['expects_credit' => true])->assertInertiaFlash('toast.type', 'error');
    $this->post("/sessions/{$this->session}/bookings", bookingForm($this->spot, version: 2))
        ->assertInertiaFlash('toast.type', 'error');

    expect(sentEmails())->toHaveCount(2);
});

test('an email that could not go out in time does not tell something that is not true any more', function () {
    $booking = bookR3();
    // The email about the booking still waits in the queue.
    cancelR3($booking);
    expect(array_map(fn ($email) => $email->getSubject(), sentEmails()))
        ->toBe(['Booking dibatalkan: Reformer Basic, Jumat, 15 Januari']);

    bookR3();
    $this->travelTo('2027-01-15 01:00:01');
    expect(sentEmails())->toHaveCount(1);
});

test('the email about a cancel goes out also after the start, because the member needs the record', function () {
    $booking = bookR3();
    sentEmails();
    $this->travelTo('2027-01-15 00:59:30');
    cancelR3($booking, expectsCredit: false);

    $this->travelTo('2027-01-15 01:01:00');

    expect(sentEmails()[1]->getTextBody())->toContain('jadi kredit Anda hangus.');
});

test('the emails have no name of a person', function () {
    DB::table('users')->update(['name' => 'evil.example']);

    $booking = bookR3();
    sentEmails();
    cancelR3($booking);

    $emails = sentEmails();
    expect($emails)->toHaveCount(2);

    foreach ($emails as $email) {
        expect($email->toString())->not->toContain('evil.example');
    }
});
