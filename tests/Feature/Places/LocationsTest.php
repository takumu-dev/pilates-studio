<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\Places\Data\TimeZone;
use App\Modules\Places\Queries\FindLocalDay;
use App\Support\LocalDay;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->actingAs($this->owner);
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function locationForm(array $changes = []): array
{
    return [
        'name' => 'Sanur',
        'address' => 'Jalan Contoh 3, Denpasar',
        'time_zone' => 'Asia/Makassar',
        'tax_name' => 'PBJT',
        'tax_rate_percent' => 10,
        'invoice_code' => 'SNR',
        'version' => 1,
        ...$changes,
    ];
}

test('an owner makes a location, and the history has all its values', function () {
    $this->post('/locations', locationForm(['invoice_code' => 'snr']))->assertRedirect('/locations');

    $this->get('/locations')->assertInertia(fn (Page $page) => $page
        ->component('places/Locations')
        ->has('locations', 1)
        ->where('locations.0.details', [
            'name' => 'Sanur',
            'address' => 'Jalan Contoh 3, Denpasar',
            'timeZone' => 'Asia/Makassar',
            'taxName' => 'PBJT',
            'taxRatePercent' => 10,
            'invoiceCode' => 'SNR',
            'version' => 1,
        ])
        ->where('locations.0.rooms', []));
    $this->get('/history')->assertInertia(fn (Page $page) => $page
        ->has('changes', 1)
        ->where('changes.0.kind', 'location')
        ->where('changes.0.changedBy', 'Larasati Hadi')
        ->where('changes.0.newValue.name', 'Sanur')
        ->where('changes.0.newValue.taxRatePercent', 10)
        ->missing('changes.0.oldValue.name'));
});

test('the history shows a change of the tax name and the tax rate, and nothing that is the same', function () {
    $location = LocationFactory::new()->createOne(['tax_name' => 'PBJT', 'tax_rate_percent' => 10]);
    $form = locationForm([
        'name' => $location->name,
        'address' => $location->address,
        'time_zone' => $location->time_zone->value,
        'invoice_code' => $location->invoice_code,
    ]);

    $this->put("/locations/{$location->id}", [...$form, 'tax_name' => 'PB1', 'tax_rate_percent' => 11])
        ->assertRedirect('/locations');
    // The same values again.
    $this->put("/locations/{$location->id}", [...$form, 'tax_name' => 'PB1', 'tax_rate_percent' => 11, 'version' => 2])
        ->assertRedirect('/locations');

    $this->get('/history')->assertInertia(fn (Page $page) => $page
        ->has('changes', 1)
        ->where('changes.0.oldValue', ['locationId' => $location->id, 'taxName' => 'PBJT', 'taxRatePercent' => 10])
        ->where('changes.0.newValue', ['locationId' => $location->id, 'taxName' => 'PB1', 'taxRatePercent' => 11]));
});

test('a form with old values cannot save over a newer tax rate', function () {
    $location = LocationFactory::new()->createOne(['tax_rate_percent' => 10]);
    $path = "/locations/{$location->id}";
    $form = locationForm(['invoice_code' => $location->invoice_code, 'time_zone' => $location->time_zone->value]);
    $this->put($path, [...$form, 'tax_rate_percent' => 11])->assertRedirect('/locations');

    $this->from($path)->put($path, [...$form, 'address' => 'Alamat baru'])
        ->assertRedirect($path)
        ->assertInertiaFlash('toast.message', 'Orang lain baru saja mengubah lokasi ini. Buka lagi lokasinya, lalu ulangi perubahan Anda.');

    $this->get($path)->assertInertia(fn (Page $page) => $page->where('details.taxRatePercent', 11));
});

test('a location must have correct values', function (string $field, mixed $wrong) {
    LocationFactory::new()->createOne(['invoice_code' => 'KMG']);

    $this->post('/locations', locationForm([$field => $wrong]))->assertInvalid($field);
})->with([
    'no name' => ['name', ''],
    'no address' => ['address', ''],
    'a time zone outside Indonesia' => ['time_zone', 'Asia/Singapore'],
    'no tax name' => ['tax_name', ''],
    'a tax rate below zero' => ['tax_rate_percent', -1],
    'a tax rate of more than 100%' => ['tax_rate_percent', 101],
    'a part of a percent' => ['tax_rate_percent', '10.5'],
    'the invoice code of a different location' => ['invoice_code', 'kmg'],
    'an invoice code with a line' => ['invoice_code', 'S-R'],
    'a long invoice code' => ['invoice_code', 'SANURX'],
]);

test('an invoice code never goes to a different location, because an invoice number is used only one time', function () {
    $sanur = LocationFactory::new()->createOne(['invoice_code' => 'SNR']);
    $this->put("/locations/{$sanur->id}", locationForm(['invoice_code' => 'SAN']))->assertRedirect('/locations');

    $this->from('/locations/new')->post('/locations', locationForm(['name' => 'Seminyak', 'invoice_code' => 'SNR']))
        ->assertRedirect('/locations/new')
        ->assertInertiaFlash('toast.message', 'Kode invoice SNR sudah pernah dipakai lokasi lain.');
    $this->get('/locations')->assertInertia(fn (Page $page) => $page->has('locations', 1));

    // The same location can use its old code again.
    $this->put("/locations/{$sanur->id}", locationForm(['invoice_code' => 'SNR', 'version' => 2]))
        ->assertRedirect('/locations');
    $this->get('/locations')->assertInertia(fn (Page $page) => $page->where('locations.0.details.invoiceCode', 'SNR'));
});

test('the time zone of a location cannot change while it has sessions that did not end', function () {
    $location = LocationFactory::new()->createOne();
    $room = RoomFactory::new()->createOne(['location_id' => $location->id]);
    $session = SessionFactory::new()->createOne(['room_id' => $room->id]);
    $form = locationForm(['invoice_code' => $location->invoice_code, 'time_zone' => 'Asia/Jayapura']);

    $this->from("/locations/{$location->id}")->put("/locations/{$location->id}", $form)
        ->assertRedirect("/locations/{$location->id}");
    $this->get("/locations/{$location->id}")->assertInertia(fn (Page $page) => $page
        ->where('details.timeZone', $location->time_zone->value)
        ->where('details.name', $location->name));

    $this->travelTo($session->ends_at);
    $this->put("/locations/{$location->id}", $form)->assertRedirect('/locations');
    $this->get("/locations/{$location->id}")->assertInertia(fn (Page $page) => $page
        ->where('details.timeZone', 'Asia/Jayapura'));
});

test('each location has its own local day, also in the last minute of the day', function (string $time, array $days) {
    foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'] as $timeZone) {
        LocationFactory::new()->createOne(['time_zone' => $timeZone]);
    }

    $this->travelTo(CarbonImmutable::parse($time));

    $this->get('/locations')->assertInertia(fn (Page $page) => $page
        ->where('locations.0.today', $days[0])
        ->where('locations.1.today', $days[1])
        ->where('locations.2.today', $days[2]));
})->with([
    'the last minute in WIT' => ['2026-12-31T23:59:59+09:00', ['2026-12-31', '2026-12-31', '2026-12-31']],
    'midnight in WIT' => ['2027-01-01T00:00:00+09:00', ['2026-12-31', '2026-12-31', '2027-01-01']],
    'the last minute in WITA' => ['2026-12-31T23:59:59+08:00', ['2026-12-31', '2026-12-31', '2027-01-01']],
    'midnight in WITA' => ['2027-01-01T00:00:00+08:00', ['2026-12-31', '2027-01-01', '2027-01-01']],
    'the last minute in WIB' => ['2026-12-31T23:59:59+07:00', ['2026-12-31', '2027-01-01', '2027-01-01']],
    'midnight in WIB' => ['2027-01-01T00:00:00+07:00', ['2027-01-01', '2027-01-01', '2027-01-01']],
]);

test('a manager sees only the own locations, with the number of reformers and mats', function () {
    $kemang = LocationFactory::new()->createOne(['name' => 'Kemang']);
    LocationFactory::new()->createOne(['name' => 'Dago']);
    $room = RoomFactory::new()->createOne(['location_id' => $kemang->id, 'name' => 'Ruang Reformer']);

    foreach ([['reformer', 'R1', 1], ['reformer', 'R2', 2], ['mat', 'M1', 3]] as [$kind, $label, $column]) {
        SpotFactory::new()->createOne([
            'room_id' => $room->id, 'kind' => $kind, 'label' => $label, 'row' => 1, 'column' => $column,
        ]);
    }

    $this->actingAs(User::factory()->withRoles(Role::Manager, $kemang->id)->withTwoFactor()->createOne());
    $this->get('/locations')->assertInertia(fn (Page $page) => $page
        ->has('locations', 1)
        ->where('locations.0.details.name', 'Kemang')
        ->where('locations.0.rooms', [
            ['id' => $room->id, 'name' => 'Ruang Reformer', 'reformers' => 2, 'mats' => 1],
        ]));
});

test('a local day counts days over the end of a month and a year', function () {
    $location = LocationFactory::new()->createOne(['time_zone' => TimeZone::Eastern]);
    $day = resolve(FindLocalDay::class)->get($location->id, CarbonImmutable::parse('2026-12-31T23:59:59+09:00'));

    expect((string) $day)->toBe('2026-12-31')
        ->and((string) $day->addDays(1))->toBe('2027-01-01')
        ->and((string) $day->addDays(59))->toBe('2027-02-28')
        ->and($day->isBefore($day->addDays(1)))->toBeTrue()
        ->and($day->isBefore($day))->toBeFalse()
        ->and($day->addDays(1)->isBefore($day))->toBeFalse();
});

test('a day that does not exist is not a local day', function (string $day) {
    expect(fn () => LocalDay::fromString($day))->toThrow(InvalidArgumentException::class);
})->with(['2027-02-30', '2027-13-01', 'tomorrow']);
