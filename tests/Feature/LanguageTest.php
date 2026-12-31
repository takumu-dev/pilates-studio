<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;

/**
 * Checks the language of a page, and one text of it that the user reads.
 */
function assertPageIn(string $language, TestResponse $response): void
{
    $response->assertInertia(fn (Page $page) => $page
        ->where('locale', $language)
        ->where('texts', fn ($texts): bool => $texts['schedule.title'] === ['id' => 'Jadwal', 'en' => 'Schedule'][$language]));
}

test('a new visitor sees the pages in Indonesian', function () {
    assertPageIn('id', $this->get('/login'));
});

test('a visitor selects a language, and the browser keeps it', function (string $language) {
    $cookie = $this->from('/login')->put('/language', ['language' => $language])
        ->assertRedirect('/login')
        ->getCookie('language');

    expect($cookie->getExpiresTime())->toBeGreaterThan(now()->addMonths(6)->getTimestamp());
    assertPageIn($language, $this->withCookie('language', $cookie->getValue())->get('/login'));
})->with(['id', 'en']);

test('a language that the application does not have is refused', function () {
    $this->from('/login')->put('/language', ['language' => 'fr'])->assertSessionHasErrors('language');

    assertPageIn('id', $this->withCookie('language', 'fr')->get('/login'));
});

test('a new account keeps the language that the visitor used', function (string $language) {
    $this->withCookie('language', $language)->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '0812 5550 0142',
        'home_location_id' => LocationFactory::new()->createOne()->id,
        'password' => 'password',
        'consent' => PrivacyText::VERSION,
    ])->assertSessionHasNoErrors();
    $this->post('/logout');

    // A different browser does not know the language.
    $this->withCookie('language', '')->post('/login', ['email' => 'test@example.com', 'password' => 'password']);

    assertPageIn($language, $this->get('/settings/profile'));
})->with(['id', 'en']);

test('a user changes the own language and not the language of a different user', function () {
    [$user, $other] = User::factory()->count(2)->create();

    $this->actingAs($user)->from('/settings/profile')->put('/language', ['language' => 'en'])
        ->assertRedirect('/settings/profile');

    assertPageIn('en', $this->get('/settings/profile'));
    assertPageIn('id', $this->actingAs($other)->get('/settings/profile'));
});

test('the language of the user is more important than the language of the browser', function () {
    $this->actingAs(User::factory()->createOne())->withCookie('language', 'en');

    assertPageIn('id', $this->get('/settings/profile'));
});

test('the errors of a form are in the language of the page', function (string $language, string $error) {
    $this->withCookie('language', $language)->post('/register')->assertSessionHasErrors(['email' => $error]);
})->with([
    ['id', 'Email wajib diisi.'],
    ['en', 'The email field is required.'],
]);

test('the page for a wrong address is in the language of the user', function (string $language, string $text) {
    $this->actingAs(User::factory()->createOne(['language' => $language]))
        ->get('/no-such-page')
        ->assertNotFound()
        ->assertSee($text);
})->with([
    ['id', 'Halaman tidak ditemukan'],
    ['en', 'Not Found'],
]);

test('the pages for an expired link and for too many tries are in the language of the visitor', function (string $language, string $tooMany, string $expired) {
    $this->withCookie('language', $language);

    foreach (range(1, 5) as $ignored) {
        $this->post('/login', ['email' => 'member@example.com', 'password' => 'wrong']);
    }
    // A real request starts with this language. The requests of a test share the application.
    app()->setLocale('id');
    $this->post('/login', ['email' => 'member@example.com', 'password' => 'wrong'])
        ->assertTooManyRequests()
        ->assertSee($tooMany);

    $this->actingAs(User::factory()->unverified()->createOne(['language' => $language]))
        ->get('/email/verify/1/a?expires=1&signature=a')
        ->assertForbidden()
        ->assertSee($expired);
})->with([
    ['id', 'Terlalu banyak permintaan', 'Tautan ini tidak berlaku lagi.'],
    ['en', 'Too Many Requests', 'Invalid signature.'],
]);
