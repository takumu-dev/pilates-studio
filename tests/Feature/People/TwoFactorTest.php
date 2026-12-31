<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

/**
 * Signs in with the password, as a person does it.
 */
function signIn(Role $role): User
{
    $user = User::factory()->withRoles($role, LocationFactory::new()->createOne()->id)->createOne();
    test()->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/schedule');

    return $user;
}

test('an owner or a manager without two-factor sign-in can open only the page that sets it up', function (Role $role) {
    signIn($role);

    foreach (['/', '/schedule', '/team', '/history', '/menu', '/settings/profile', '/settings/security', '/wrong-address'] as $path) {
        $this->get($path)->assertRedirect('/settings/two-factor');
    }

    $this->post('/team')->assertRedirect('/settings/two-factor');
    $this->patch('/settings/profile', ['name' => 'New', 'email' => 'new@example.com'])->assertRedirect('/settings/two-factor');

    $this->get('/settings/two-factor')->assertOk();
    $this->from('/settings/two-factor')->put('/language', ['language' => 'en'])->assertRedirect('/settings/two-factor');
    $this->post('/logout')->assertRedirect('/');
})->with([[Role::Owner], [Role::Manager]]);

test('two-factor sign-in is optional for the other users', function (Role $role) {
    signIn($role);

    $this->get('/schedule')->assertOk();
    $this->get('/settings/two-factor')->assertInertia(fn (Assert $page) => $page->where('isRequired', false));
})->with([[Role::FrontDesk], [Role::Instructor], [Role::Member]]);

test('a manager sets up the two-factor sign-in, gets the recovery codes, and uses it', function () {
    $user = signIn(Role::Manager);
    $key = $this->get('/settings/two-factor')->assertOk()->inertiaProps('setupKey');

    // A wrong code, and the same key after it.
    $this->from('/settings/two-factor')->post('/settings/two-factor', ['code' => '000000'])
        ->assertRedirect('/settings/two-factor')
        ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
    expect($this->get('/settings/two-factor')->inertiaProps('setupKey'))->toBe($key);
    $this->get('/schedule')->assertRedirect('/settings/two-factor');
    $this->get('/settings/recovery-codes')->assertRedirect('/settings/two-factor');

    $code = resolve(Google2FA::class)->getCurrentOtp($key);
    $this->post('/settings/two-factor', ['code' => $code])->assertRedirect('/settings/recovery-codes');
    $codes = $this->get('/settings/recovery-codes')->assertOk()->inertiaProps('codes');
    expect($codes)->toHaveCount(8);
    $this->get('/team')->assertOk();

    // The page does not show the key a second time.
    $this->get('/settings/two-factor')->assertRedirect('/settings/security');

    $this->post('/logout');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
    $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertRedirect('/schedule');
    $this->assertAuthenticatedAs($user);
});

test('new recovery codes replace the old ones', function () {
    $user = User::factory()->withTwoFactor()->createOne();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post('/settings/recovery-codes')->assertRedirect('/settings/recovery-codes');
    expect($this->get('/settings/recovery-codes')->inertiaProps('codes'))
        ->toHaveCount(8)->not->toContain('recovery-code-1');
});

test('the pages with the key and the codes ask for the password after some time', function (string $path) {
    $this->actingAs(User::factory()->withTwoFactor()->createOne())
        ->get($path)->assertRedirect('/user/confirm-password');
})->with(['/settings/two-factor', '/settings/recovery-codes']);
