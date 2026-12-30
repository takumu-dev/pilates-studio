<?php

declare(strict_types=1);

use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// This test goes around the application: the database itself must refuse the change.

test('the database refuses a change or a deletion of a credit entry', function (Closure $change) {
    CreditEntryFactory::new()->create(['amount' => 5]);

    expect(fn () => DB::transaction(fn () => $change()))
        ->toThrow(QueryException::class, 'A credit entry never changes.');
    expect((int) DB::table('credit_entries')->sum('amount'))->toBe(5);
})->with([
    'change' => fn () => DB::table('credit_entries')->update(['amount' => 6]),
    'deletion' => fn () => DB::table('credit_entries')->delete(),
    'deletion of the full table' => fn () => DB::table('credit_entries')->truncate(),
]);
