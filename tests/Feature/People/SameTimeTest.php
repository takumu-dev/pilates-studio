<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use App\Support\Refusal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;

test('two owners who remove each other at the same time leave one owner', function () {
    // The other connections see only data that is saved. The next test then gets a new database.
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
    $newOwner = fn (): User => User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $owner = $newOwner();

    foreach (range(1, 5) as $round) {
        $owners = [$owner, $newOwner()];

        // A refusal is correct. A deadlock in the database is not, and it comes back as a message here.
        $this->withoutExceptionHandling([Refusal::class, AuthorizationException::class]);
        $messages = sendTogether([
            fn () => $this->actingAs($owners[0])->delete("/team/{$owners[1]->id}"),
            fn () => $this->actingAs($owners[1])->delete("/team/{$owners[0]->id}"),
        ]);

        expect(implode(' ', array_keys($messages)))->not->toContain('SQLSTATE');

        $this->withExceptionHandling();
        $left = array_values(array_filter(
            $owners,
            fn (User $user): bool => $this->actingAs($user)->get('/history')->isOk(),
        ));
        expect($left)->toHaveCount(1);
        [$owner] = $left;
    }
});
