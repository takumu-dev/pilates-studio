<?php

declare(strict_types=1);

use App\Modules\Credits\Data\CreditEntryType;
use Database\Factories\Modules\Credits\Models\CreditEntryFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// These tests go around the application: the database itself must refuse the wrong data.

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

test('the database refuses an amount that does not agree with the type of the entry', function (CreditEntryType $type, int $amount) {
    expect(fn () => DB::transaction(fn () => CreditEntryFactory::new()->create(['type' => $type, 'amount' => $amount])))
        ->toThrow(QueryException::class, 'credit_entries_amount_agrees_with_type');
})->with([
    'an added credit below zero' => [CreditEntryType::Added, -1],
    'a returned credit below zero' => [CreditEntryType::Returned, -1],
    'a used credit above zero' => [CreditEntryType::Used, 1],
    'an expired credit above zero' => [CreditEntryType::Expired, 1],
    'a removed credit above zero' => [CreditEntryType::Removed, 1],
    'nothing' => [CreditEntryType::Used, 0],
]);

test('the database refuses a second return of one used credit', function () {
    $used = CreditEntryFactory::new()->create(['type' => CreditEntryType::Used, 'amount' => -1]);
    $return = fn () => CreditEntryFactory::new()->create([
        'credit_batch_id' => $used->credit_batch_id, 'type' => CreditEntryType::Returned, 'returns_entry_id' => $used->id,
    ]);
    $return();

    expect(fn () => DB::transaction($return))->toThrow(UniqueConstraintViolationException::class);
});
