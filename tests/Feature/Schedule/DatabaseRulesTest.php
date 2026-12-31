<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Schedule\Data\SessionKind;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// These rules must also stop a change that does not go through an action.

beforeEach(function () {
    $this->room = RoomFactory::new()->createOne()->id;
    $this->ayu = User::factory()->createOne()->id;
    SessionFactory::new()->createOne([
        'room_id' => $this->room,
        'instructor_id' => $this->ayu,
        'starts_at' => '2027-01-05 11:00:00',
        'ends_at' => '2027-01-05 11:50:00',
    ]);
});

test('the database refuses two sessions of one instructor at the same time, also at different locations', function (string $start, string $end) {
    expect(fn () => SessionFactory::new()->createOne([
        'instructor_id' => $this->ayu, 'starts_at' => $start, 'ends_at' => $end,
    ]))->toThrow(QueryException::class, 'sessions_one_at_a_time_for_an_instructor');
})->with([
    'the same time' => ['2027-01-05 11:00:00', '2027-01-05 11:50:00'],
    'the last second' => ['2027-01-05 11:49:59', '2027-01-05 12:40:00'],
    'around it' => ['2027-01-05 10:00:00', '2027-01-05 13:00:00'],
]);

test('the database refuses two group classes in one room at the same time', function () {
    expect(fn () => SessionFactory::new()->createOne([
        'room_id' => $this->room, 'starts_at' => '2027-01-05 11:30:00',
    ]))->toThrow(QueryException::class, 'sessions_one_group_class_at_a_time_in_a_room');
});

test('a session can start when the session before it ends', function () {
    SessionFactory::new()->createOne([
        'room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-05 11:50:00',
    ]);
})->throwsNoExceptions();

test('a cancelled session does not block the room or the instructor', function () {
    $cancelled = ['room_id' => $this->room, 'instructor_id' => $this->ayu, 'starts_at' => '2027-01-05 11:00:00'];

    SessionFactory::new()->count(2)->create([...$cancelled, 'cancelled_at' => now()]);
})->throwsNoExceptions();

test('the database refuses values that are not possible', function (Closure $save, string $rule) {
    expect($save)->toThrow(QueryException::class, $rule);
})->with([
    'an end before the start' => [
        fn () => SessionFactory::new()->createOne(['starts_at' => '2027-01-06 11:00:00', 'ends_at' => '2027-01-06 11:00:00']),
        'sessions_end_is_after_start',
    ],
    'an unknown kind' => [
        fn () => DB::table('sessions')->update(['kind' => 'party']),
        'sessions_kind_is_known',
    ],
    'a class type without a length' => [
        fn () => ClassTypeFactory::new()->createOne(['minutes' => 0]),
        'class_types_length_is_possible',
    ],
    'two class types with one name' => [
        fn () => ClassTypeFactory::new()->count(2)->create(['name' => 'Reformer Basic']),
        'class_types_name_unique',
    ],
]);

test('each kind of session is known in the database', function () {
    foreach (SessionKind::cases() as $kind) {
        SessionFactory::new()->createOne(['kind' => $kind]);
    }
})->throwsNoExceptions();
