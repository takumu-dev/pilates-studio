<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('the link in the email confirms the email address', function (string $language, string $subject) {
    $user = User::factory()->unverified()->createOne(['language' => $language]);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('home'));

    [$email] = sentEmails();
    expect($email->getTo()[0]->getAddress())->toBe($user->email)
        ->and($email->getSubject())->toBe($subject);
    $this->get(linkIn($email))->assertRedirect(route('schedule', ['verified' => 1]));
    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
})->with([
    ['id', 'Konfirmasi email Anda'],
    ['en', 'Confirm your email address'],
]);

test('a link for the old email address does not go to the new one', function () {
    $user = User::factory()->unverified()->createOne();
    $this->actingAs($user)->post(route('verification.send'));
    $this->patch('/settings/profile', ['name' => $user->name, 'email' => 'new@example.com'])->assertSessionHasNoErrors();

    expect(sentEmails())->toBe([]);

    $this->post(route('verification.send'));
    expect(sentEmails()[0]->getTo()[0]->getAddress())->toBe('new@example.com');
});

test('a new account gets the email in the language of the page', function () {
    $this->withCookie('language', 'en')->post('/register', [
        'name' => 'Test User',
        'email' => 'member@example.com',
        'phone' => '0812 5550 0142',
        'home_location_id' => LocationFactory::new()->createOne()->id,
        'password' => 'password',
        'consent' => PrivacyText::VERSION,
    ])->assertSessionHasNoErrors();

    expect(sentEmails()[0]->getSubject())->toBe('Confirm your email address');
});

test('a user with a confirmed email address does not get the email', function () {
    $this->actingAs(User::factory()->createOne())
        ->post(route('verification.send'))
        ->assertRedirect(route('schedule', absolute: false));

    expect(sentEmails())->toBe([]);
});
