<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Credits\Data\CreditKind;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;

// Which credit pays for a booking. The class is on Friday 15 January 2027 in Jakarta, which is a
// different day than in UTC.

beforeEach(function () {
    $this->travelTo('2027-01-10 03:00:00');
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->member = User::factory()->createOne();
});

/**
 * @return array{session: int, spot: int}
 */
function classAt(int $locationId, string $startsAt = '2027-01-14 23:30:00'): array
{
    $room = RoomFactory::new()->createOne(['location_id' => $locationId])->id;

    return [
        'session' => SessionFactory::new()->createOne(['room_id' => $room, 'starts_at' => $startsAt])->id,
        'spot' => SpotFactory::new()->createOne(['room_id' => $room])->id,
    ];
}

/**
 * @return string|null the message of the refusal, or null after a booking
 */
function bookClass(array $class): ?string
{
    $response = test()->actingAs(test()->member)
        ->post("/sessions/{$class['session']}/bookings", bookingForm($class['spot']));

    if (str_contains((string) $response->headers->get('Location'), '/bookings/')) {
        return null;
    }

    // An error that has no message must not look like a booking.
    return session()->get('inertia.flash_data')['toast']['message'] ?? throw new RuntimeException('The booking gave no message.');
}

/**
 * @return array<string, mixed>|null the credits that the page shows before the booking
 */
function creditsFor(array $class): ?array
{
    return test()->actingAs(test()->member)->get("/sessions/{$class['session']}/book")->inertiaProps('terms.credits');
}

const NO_CREDIT = 'Tidak ada kredit grup yang berlaku untuk sesi ini.';

test('a credit pays only on its valid days, which are days at the location of the session', function (string $timeZone, string $startsAt, string $first, string $last, bool $pays) {
    $location = LocationFactory::new()->createOne(['time_zone' => $timeZone])->id;
    $class = classAt($location, $startsAt);
    addCredits($this->member, 1, batch: ['first_valid_on' => $first, 'last_valid_on' => $last]);

    expect(creditsFor($class) !== null)->toBe($pays)
        ->and(bookClass($class))->toBe($pays ? null : NO_CREDIT);
})->with([
    'only day, Jakarta' => ['Asia/Jakarta', '2027-01-14 23:30:00', '2027-01-15', '2027-01-15', true],
    'last minute of the last day, Jakarta' => ['Asia/Jakarta', '2027-01-15 16:59:00', '2027-01-10', '2027-01-15', true],
    'first minute after the last day, Jakarta' => ['Asia/Jakarta', '2027-01-15 17:00:00', '2027-01-10', '2027-01-15', false],
    'first minute of the first day, Jakarta' => ['Asia/Jakarta', '2027-01-14 17:00:00', '2027-01-15', '2027-02-15', true],
    'last minute before the first day, Jakarta' => ['Asia/Jakarta', '2027-01-14 16:59:00', '2027-01-15', '2027-02-15', false],
    'last minute of the last day, Makassar' => ['Asia/Makassar', '2027-01-15 15:59:00', '2027-01-10', '2027-01-15', true],
    'first minute after the last day, Makassar' => ['Asia/Makassar', '2027-01-15 16:00:00', '2027-01-10', '2027-01-15', false],
    'last minute of the last day, Jayapura' => ['Asia/Jayapura', '2027-01-15 14:59:00', '2027-01-10', '2027-01-15', true],
    'first minute after the last day, Jayapura' => ['Asia/Jayapura', '2027-01-15 15:00:00', '2027-01-10', '2027-01-15', false],
]);

test('a credit pays only at its valid locations', function () {
    addCreditsAt([$this->dago], $this->member, 5);
    $kemang = classAt($this->kemang);

    expect(creditsFor($kemang))->toBeNull()
        ->and(bookClass($kemang))->toBe(NO_CREDIT)
        ->and(bookClass(classAt($this->dago)))->toBeNull();
});

test('a credit pays only for its kind of session', function () {
    addCredits($this->member, 5, CreditKind::Private);

    $class = classAt($this->kemang);

    expect(creditsFor($class))->toBeNull()->and(bookClass($class))->toBe(NO_CREDIT);
});

test('the credit that expires first pays first', function () {
    addCredits($this->member, 2, batch: ['last_valid_on' => '2027-02-20']);
    addCredits($this->member, 1, batch: ['last_valid_on' => '2027-01-20']);
    $class = classAt($this->kemang);

    expect(creditsFor($class))->toMatchArray(['lastValidOn' => '2027-01-20', 'left' => 1])
        ->and(bookClass($class))->toBeNull();

    // The other batch still has all its credits, and pays for the next booking.
    expect($this->get('/bookings')->inertiaProps('bookings.0.credit'))->toMatchArray(['lastValidOn' => '2027-01-20', 'left' => 0])
        ->and(creditsFor(classAt($this->kemang, '2027-01-15 05:00:00')))->toMatchArray(['lastValidOn' => '2027-02-20', 'left' => 2]);
});

test('when two credits expire on the same day, the credit of the older purchase pays first', function () {
    foreach ([3, 7] as $credits) {
        addCredits($this->member, $credits, batch: ['last_valid_on' => '2027-01-20']);
    }

    expect(creditsFor(classAt($this->kemang))['left'])->toBe(3);
});

test('a credit that expires first but is not valid for the session does not stop the booking', function () {
    addCreditsAt([$this->dago], $this->member, 1, batch: ['last_valid_on' => '2027-01-16']);
    addCredits($this->member, 1, CreditKind::Private, ['last_valid_on' => '2027-01-16']);
    addCredits($this->member, 1, batch: ['last_valid_on' => '2027-01-14']);
    addCredits($this->member, 4, batch: ['last_valid_on' => '2027-01-31']);

    expect(creditsFor(classAt($this->kemang)))->toMatchArray(['lastValidOn' => '2027-01-31', 'left' => 4]);
});
