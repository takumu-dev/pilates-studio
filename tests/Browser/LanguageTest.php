<?php

declare(strict_types=1);

use App\Models\User;

test('a visitor changes the language of the page and back', function () {
    $language = 'document.documentElement.lang';

    visit('/login')->resize(360, 740)
        ->assertSee('Kata sandi')
        ->assertScript($language, 'id')
        ->assertAriaAttribute('[aria-label="Bahasa Indonesia"]', 'pressed', 'true')
        ->click('[aria-label="English"]')
        ->assertSee('Forgot your password?')
        ->assertScript($language, 'en')
        ->assertAriaAttribute('[aria-label="English"]', 'pressed', 'true')
        ->click('[aria-label="Bahasa Indonesia"]')
        ->assertSee('Lupa kata sandi?')
        ->assertScript($language, 'id')
        ->assertPathIs('/login')
        ->assertNoJavaScriptErrors();
});

test('the back button does not show a page in the old language', function () {
    $page = visit('/login')
        ->click('Lupa kata sandi?')
        ->assertPathIs('/forgot-password')
        ->click('[aria-label="English"]')
        ->assertSee('Send link');
    $page->script('history.back()');

    $page->assertPathIs('/login')
        ->assertSee('Forgot your password?')
        ->assertDontSee('Lupa kata sandi?');
});

test('the pages are in the language of the user after the sign-in', function () {
    User::factory()->create(['email' => 'member@example.com', 'language' => 'en']);

    visit('/login')->resize(360, 740)
        ->fill('email', 'member@example.com')
        ->fill('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/dashboard')
        ->press('Open or close the menu')
        ->assertSee('Schedule')
        ->assertNoJavaScriptErrors();
});

test('a user changes the language in the profile, and sees it on the next page', function () {
    $this->actingAs(User::factory()->createOne());

    visit('/settings/profile')->resize(360, 740)
        ->assertSee('Bahasa halaman dan email')
        ->click('main [aria-label="English"] >> nth=1')
        ->assertSee('The language of the pages and the emails')
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->click('Appearance')
        ->assertSee('The colors of the pages on this device')
        ->assertNoJavaScriptErrors();
});

test('the pages of the account have no serious accessibility problem', function (string $path) {
    $this->actingAs(User::factory()->createOne());

    visit($path)->resize(360, 740)
        ->assertScript('document.documentElement.scrollWidth <= 360')
        ->assertNoAccessibilityIssues();
})->with(['/dashboard', '/settings/profile', '/settings/appearance']);
