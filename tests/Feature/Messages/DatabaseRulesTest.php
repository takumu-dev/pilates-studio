<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('the database refuses a second message for the same occasion', function () {
    $row = [
        'person_id' => User::factory()->createOne()->id,
        'kind' => 'messages.email_check',
        'occasion' => 'session 1',
    ];
    DB::table('one_time_messages')->insert($row);

    expect(fn () => DB::table('one_time_messages')->insert($row))
        ->toThrow(UniqueConstraintViolationException::class);
});
