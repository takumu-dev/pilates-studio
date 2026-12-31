<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Modules\Schedule\Actions\SaveClassType;
use App\Modules\Schedule\Data\ClassTypeDetails;
use App\Modules\Schedule\Data\SaveClassTypeRefusal;
use App\Support\Refusal;

beforeEach(function () {
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());
});

test('an owner adds and changes a class type, and the history has the old and the new values', function () {
    $this->post('/class-types', ['name' => 'Reformer Basic', 'minutes' => 50])
        ->assertRedirect('/class-types')
        ->assertInertiaFlash('toast.message', 'Jenis kelas disimpan.');
    $type = $this->get('/class-types')->inertiaProps('classTypes.0.id');
    $this->put("/class-types/{$type}", ['name' => 'Reformer Basic', 'minutes' => 55]);
    $this->put("/class-types/{$type}", ['name' => 'Reformer Basic', 'minutes' => 55]);

    expect($this->get('/class-types')->inertiaProps('classTypes'))
        ->toBe([['id' => $type, 'name' => 'Reformer Basic', 'minutes' => 55]])
        ->and(array_map(
            fn (array $change): array => [$change['kind'], $change['oldValue'], $change['newValue']],
            $this->get('/history')->inertiaProps('changes'),
        ))->toEqual([
            ['class_type', ['name' => 'Reformer Basic', 'minutes' => 50], ['name' => 'Reformer Basic', 'minutes' => 55]],
            ['class_type', [], ['name' => 'Reformer Basic', 'minutes' => 50]],
        ]);
});

test('a name that a different owner added at the same time is refused', function () {
    $save = fn () => app(SaveClassType::class)->handle(auth()->user()->id, null, new ClassTypeDetails('Mat Flow', 50));
    $save();

    // The form found no class type with this name.
    expect($save)->toThrow(Refusal::class, SaveClassTypeRefusal::NameTaken->value);
});

test('a class type must have correct values', function (string $field, mixed $wrong) {
    $this->post('/class-types', ['name' => 'Mat Flow', 'minutes' => 50]);

    $this->post('/class-types', ['name' => 'Reformer Basic', 'minutes' => 50, $field => $wrong])
        ->assertSessionHasErrors($field);
})->with([['name', ''], ['name', 'Mat Flow'], ['minutes', ''], ['minutes', 9], ['minutes', 241]]);
