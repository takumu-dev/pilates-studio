<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

test('a command makes the first owner of a new installation', function () {
    $user = User::factory()->withTwoFactor()->createOne(['email' => 'larasati@example.com']);

    expect(Artisan::call('studio:make-owner', ['email' => 'Larasati@example.com']))->toBe(0);

    // The application made this change, so the history has no name for it.
    $this->actingAs($user)->get('/history')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('changes', 1)
        ->where('changes.0.changedBy', null)
        ->where('changes.0.person', $user->name)
        ->where('auth.roles', [Role::Owner->value, Role::Member->value]));
});

test('the command refuses an address without an account, and an address that nobody confirmed', function () {
    User::factory()->unverified()->create(['email' => 'stranger@example.com']);

    foreach (['nobody@example.com', 'stranger@example.com'] as $email) {
        expect(Artisan::call('studio:make-owner', ['email' => $email]))->toBe(1)
            ->and(Artisan::output())->toContain('There is no account with this confirmed email address.');
    }
});
