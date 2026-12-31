<?php

declare(strict_types=1);

use App\Modules\Places\Models\Location;
use App\Modules\Places\Models\Spot;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// These tests go around the application: the database itself must refuse the wrong data.

test('the database refuses two spots with the same name or the same place in a room', function (array $second) {
    $spot = SpotFactory::new()->createOne(['label' => 'R1', 'row' => 1, 'column' => 1]);

    expect(fn () => DB::transaction(fn () => SpotFactory::new()->create(['room_id' => $spot->room_id, ...$second])))
        ->toThrow(UniqueConstraintViolationException::class);
})->with([
    'the same name' => [['label' => 'R1', 'row' => 1, 'column' => 2]],
    'the same place' => [['label' => 'R2', 'row' => 1, 'column' => 1]],
]);

test('the database refuses a spot of an unknown kind', function () {
    $spot = SpotFactory::new()->createOne();

    expect(fn () => DB::transaction(fn () => Spot::query()->toBase()->where('id', $spot->id)->update(['kind' => 'chair'])))
        ->toThrow(QueryException::class, 'spots_kind_is_known');
});

test('the database keeps an invoice code with its first location', function () {
    $first = LocationFactory::new()->createOne(['invoice_code' => 'KMG']);
    Location::query()->toBase()->where('id', $first->id)->update(['invoice_code' => 'NEW']);

    expect(fn () => DB::transaction(fn () => LocationFactory::new()->createOne(['invoice_code' => 'KMG'])))
        ->toThrow(UniqueConstraintViolationException::class, 'used_invoice_codes');
});

test('the database refuses a location with wrong data', function (string $rule, array $wrong) {
    LocationFactory::new()->createOne(['invoice_code' => 'KMG']);
    $location = LocationFactory::new()->createOne();

    expect(fn () => DB::transaction(fn () => Location::query()->toBase()->where('id', $location->id)->update($wrong)))
        ->toThrow(QueryException::class, $rule);
})->with([
    'a time zone outside Indonesia' => ['locations_time_zone_is_in_indonesia', ['time_zone' => 'Asia/Singapore']],
    'a tax rate below zero' => ['locations_tax_rate_is_a_percentage', ['tax_rate_percent' => -1]],
    'a tax rate of more than 100%' => ['locations_tax_rate_is_a_percentage', ['tax_rate_percent' => 101]],
    'the invoice code of a different location' => ['locations_invoice_code_unique', ['invoice_code' => 'KMG']],
]);
