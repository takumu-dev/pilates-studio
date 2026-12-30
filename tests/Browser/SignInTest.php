<?php

declare(strict_types=1);

use App\Models\User;

test('a user signs in on a phone', function () {
    User::factory()->create(['email' => 'member@example.com', 'name' => 'Demo Member']);

    visit('/')->on()->mobile()
        ->assertSee('Pilates Studio')
        ->click('Masuk')
        ->assertPathIs('/login')
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/dashboard')
        ->assertSee('Beranda')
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

test('the public pages have no serious accessibility problem', function (string $path) {
    visit($path)->on()->mobile()->assertNoAccessibilityIssues();
})->with(['/', '/login', '/register', '/forgot-password']);
