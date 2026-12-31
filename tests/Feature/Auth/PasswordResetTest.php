<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('the answer does not say if an address has an account', function (string $language, string $answer) {
    $user = User::factory()->createOne(['language' => $language]);
    $ask = fn (string $email) => $this->withCookie('language', $language)
        ->from('/forgot-password')->post('/forgot-password', ['email' => $email]);

    // An account, the same account a moment later, and no account.
    foreach ([$user->email, $user->email, 'nobody@example.com'] as $email) {
        $ask($email)->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionHas('status', $answer);
    }

    expect(sentEmails())->toHaveCount(1)
        ->and(sentEmails()[0]->getTo()[0]->toString())->toBe($user->email);
})->with([
    ['id', 'Jika email ini terdaftar, tautan sudah dikirim.'],
    ['en', 'If this email address has an account, the link is sent.'],
]);

test('a wrong link gives the same error for each address', function (string $language, string $error) {
    $user = User::factory()->createOne();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->withCookie('language', $language)->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $email,
            'password' => 'a new password',
            'password_confirmation' => 'a new password',
        ])->assertSessionHasErrors(['email' => $error]);
    }
})->with([
    ['id', 'Tautan ini tidak berlaku lagi. Minta tautan baru.'],
    ['en', 'This password reset token is invalid.'],
]);
