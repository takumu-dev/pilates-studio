<?php

declare(strict_types=1);

use App\Models\User;

test('a user signs in on a phone', function () {
    User::factory()->create(['email' => 'member@example.com', 'name' => 'Demo Member']);

    visit('/')->on()->mobile()
        ->assertSee('Pilates Studio')
        ->click('Log in')
        ->assertPathIs('/login')
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('Log in')
        ->assertPathIs('/dashboard')
        ->assertSee('Dashboard')
        ->assertNoJavaScriptErrors();
});

test('a wrong password does not sign in', function () {
    User::factory()->create(['email' => 'member@example.com']);

    visit('/login')->on()->mobile()
        ->fill('email', 'member@example.com')
        ->fill('password', 'wrong')
        ->press('Log in')
        ->assertSee('These credentials do not match our records.')
        ->assertPathIs('/login');
});

test('the public pages have no serious accessibility problem', function (string $path) {
    visit($path)->on()->mobile()->assertNoAccessibilityIssues();
})->with(['/', '/login', '/register', '/forgot-password']);
