<?php

declare(strict_types=1);

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

test('a user signs in on a phone', function () {
    User::factory()->create(['email' => 'member@example.com', 'name' => 'Demo Member']);

    visit('/')->on()->mobile()
        ->assertSee('Pilates Studio')
        ->click('Masuk')
        ->assertPathIs('/login')
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/schedule')
        ->assertSee('Jadwal')
        ->assertNoJavaScriptErrors();
});

test('a wrong password does not sign in', function () {
    User::factory()->create(['email' => 'member@example.com']);

    visit('/login')->on()->mobile()
        ->fill('email', 'member@example.com')
        ->fill('password', 'wrong')
        ->press('@login-button')
        ->assertSee('Email atau kata sandi salah.')
        ->assertPathIs('/login');
});

test('a user with two-factor sign-in uses the code of the app', function () {
    $secret = resolve(Google2FA::class)->generateSecretKey();
    User::factory()->withTwoFactor()->create([
        'email' => 'member@example.com',
        'two_factor_secret' => encrypt($secret),
    ]);

    visit('/login')->on()->mobile()
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/two-factor-challenge')
        ->assertButtonDisabled('Masuk')
        ->assertNoAccessibilityIssues()
        ->type('#otp', resolve(Google2FA::class)->getCurrentOtp($secret))
        ->press('Masuk')
        ->assertPathIs('/schedule')
        ->assertNoJavaScriptErrors();
});

test('a user without the phone uses a recovery code', function () {
    User::factory()->withTwoFactor()->create(['email' => 'member@example.com']);

    visit('/login')->on()->mobile()
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->press('Pakai kode cadangan')
        ->fill('recovery_code', 'recovery-code-1')
        ->press('Masuk')
        ->assertPathIs('/schedule')
        ->assertNoJavaScriptErrors();
});

test('on a phone, the menu opens the account and shows where the user is', function () {
    $this->actingAs(User::factory()->createOne());

    visit('/schedule')->resize(360, 740)
        ->assertAriaAttribute('nav.sticky a[href$="/schedule"]', 'current', 'page')
        ->click('nav.sticky a[href$="/settings/profile"]')
        ->assertPathIs('/settings/profile')
        ->assertAriaAttribute('nav.sticky a[href$="/settings/profile"]', 'current', 'page')
        ->click('Keamanan')
        ->fill('password', 'password')
        ->press('Konfirmasi')
        ->assertPathIs('/settings/security')
        ->assertAriaAttribute('nav.sticky a[href$="/settings/profile"]', 'current', 'page')
        ->assertNoJavaScriptErrors();
});

test('the public pages have no serious accessibility problem', function (string $path) {
    visit($path)->on()->mobile()->assertNoAccessibilityIssues();
})->with(['/', '/login', '/register', '/forgot-password', '/privacy']);
