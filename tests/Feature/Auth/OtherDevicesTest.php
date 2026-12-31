<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;

beforeEach(fn () => config(['session.driver' => 'database']));

/**
 * Sends a request from a device. Each device has its own cookies.
 *
 * @param  array<string, string>  $cookies
 */
function onDevice(array &$cookies, string $method, string $path, array $data = []): TestResponse
{
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
    auth()->forgetGuards();
    $response = test()->withCredentials()->call($method, $path, $data, array_map(
        fn (string $value): string => $value,
        $cookies,
    ));

    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = (string) $cookie->getValue();
    }

    return $response;
}

test('a new password ends the sign-ins on the other devices', function () {
    $user = User::factory()->createOne(['email' => 'dimas@example.com']);
    [$stranger, $own] = [[], []];
    onDevice($stranger, 'POST', '/login', ['email' => 'dimas@example.com', 'password' => 'password', 'remember' => 'on']);
    onDevice($stranger, 'GET', '/schedule')->assertOk();

    onDevice($own, 'POST', '/reset-password', [
        'token' => Password::createToken($user),
        'email' => 'dimas@example.com',
        'password' => 'a new password',
        'password_confirmation' => 'a new password',
    ])->assertRedirect('/login');

    onDevice($stranger, 'GET', '/schedule')->assertRedirect('/login');
});

test('a user who changes the password stays signed in on this device only', function () {
    User::factory()->createOne(['email' => 'dimas@example.com']);
    [$other, $own] = [[], []];

    foreach ([&$other, &$own] as &$device) {
        onDevice($device, 'POST', '/login', ['email' => 'dimas@example.com', 'password' => 'password']);
        onDevice($device, 'GET', '/schedule')->assertOk();
    }

    onDevice($own, 'PUT', '/settings/password', [
        'current_password' => 'password',
        'password' => 'a new password',
        'password_confirmation' => 'a new password',
    ])->assertSessionHasNoErrors();

    onDevice($own, 'GET', '/schedule')->assertOk();
    onDevice($other, 'GET', '/schedule')->assertRedirect('/login');
});

test('the setup of the two-factor sign-in ends the sign-ins with only the password', function () {
    $user = User::factory()->withRoles(Role::Manager, LocationFactory::new()->createOne()->id)->createOne(['email' => 'nia@example.com']);
    [$thief, $own] = [[], []];

    foreach ([&$thief, &$own] as &$device) {
        onDevice($device, 'POST', '/login', ['email' => 'nia@example.com', 'password' => 'password', 'remember' => 'on']);
    }

    $key = onDevice($own, 'GET', '/settings/two-factor')->assertOk()->inertiaProps('setupKey');
    onDevice($own, 'POST', '/settings/two-factor', ['code' => resolve(Google2FA::class)->getCurrentOtp($key)])
        ->assertRedirect('/settings/recovery-codes');

    onDevice($own, 'GET', '/team')->assertOk();
    onDevice($thief, 'GET', '/team')->assertRedirect('/login');
});

test('after the sign-out, the browser forgets the pages of the user', function () {
    $this->actingAs(User::factory()->createOne())->get('/schedule')->assertSee('encryptHistory');

    $this->followingRedirects()->post('/logout')->assertSee('clearHistory');
});

test('a link for the old address does not confirm the new address at the same time', function () {
    // The other connections see only data that is saved. The next test then gets a new database.
    DB::rollBack();
    RefreshDatabaseState::$migrated = false;
    config(['session.driver' => 'array']);

    foreach (range(1, 10) as $round) {
        $user = User::factory()->unverified()->createOne();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        sendTogether([
            fn () => $this->actingAs($user->fresh())->get($link),
            fn () => $this->actingAs($user->fresh())->patch('/settings/profile', ['name' => 'New name', 'email' => "new{$round}@example.com"]),
        ]);

        // The page to confirm the address opens only while the address is not confirmed.
        $this->actingAs($user->fresh())->get('/email/verify')->assertOk();
    }
});
