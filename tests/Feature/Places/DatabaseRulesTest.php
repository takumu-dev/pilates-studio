<?php

declare(strict_types=1);

use Database\Factories\Modules\Places\Models\SpotFactory;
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
