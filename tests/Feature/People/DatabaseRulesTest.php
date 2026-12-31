<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\People\Models\ChangeFactory;
use Database\Factories\Modules\People\Models\ConsentFactory;
use Database\Factories\Modules\People\Models\OwnLocationFactory;
use Database\Factories\Modules\People\Models\RoleAssignmentFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// These tests go around the application: the database itself must refuse the wrong data.

test('the database refuses a change or a deletion of the history', function (Closure $change) {
    ChangeFactory::new()->create();

    expect(fn () => DB::transaction(fn () => $change()))
        ->toThrow(QueryException::class, 'The history never changes.');
    expect(DB::table('changes')->sole()->kind)->toBe('roles');
})->with([
    'change' => fn () => DB::table('changes')->update(['kind' => 'other']),
    'deletion' => fn () => DB::table('changes')->delete(),
    'deletion of the full table' => fn () => DB::table('changes')->truncate(),
]);

test('the database refuses the deletion of a person in the history', function () {
    $change = ChangeFactory::new()->create();

    expect(fn () => DB::transaction(fn () => DB::table('users')->where('id', $change->person_id)->delete()))
        ->toThrow(QueryException::class, 'changes_person_id_foreign');
});

test('the database refuses an unknown role', function () {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('role_assignments')->insert(['person_id' => $user->id, 'role' => 'boss'])))
        ->toThrow(QueryException::class, 'role_assignments_role_is_known');
});

test('the database refuses the same role or the same location a second time', function () {
    $user = User::factory()->withRoles(Role::Instructor)->create();
    $own = OwnLocationFactory::new()->create(['person_id' => $user->id]);

    expect(fn () => DB::transaction(fn () => RoleAssignmentFactory::new()->create(['person_id' => $user->id, 'role' => Role::Instructor])))
        ->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => DB::transaction(fn () => OwnLocationFactory::new()->create(['person_id' => $user->id, 'location_id' => $own->location_id])))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('the database keeps one consent for each version, and only for a person who exists', function () {
    // The factory also makes a consent for the new user.
    $user = User::factory()->create();

    expect(fn () => DB::transaction(fn () => ConsentFactory::new()->create(['person_id' => $user->id])))
        ->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => DB::transaction(fn () => ConsentFactory::new()->create(['person_id' => 999_999])))
        ->toThrow(QueryException::class, 'consents_person_id_foreign');
});

test('the database refuses a home location that does not exist', function () {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('users')->where('id', $user->id)->update(['home_location_id' => 999_999])))
        ->toThrow(QueryException::class, 'users_home_location_id_foreign');
});
