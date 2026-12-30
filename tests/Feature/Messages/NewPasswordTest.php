<?php

declare(strict_types=1);

use App\Models\User;

test('the email for a new password is in the language of the user, not of the visitor', function (string $language, string $visitor, string $subject, string $button) {
    $user = User::factory()->createOne(['language' => $language]);

    $this->withCookie('language', $visitor)->from('/forgot-password')
        ->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors();

    [$email] = sentEmails();
    expect($email->getTo()[0]->getAddress())->toBe($user->email)
        ->and($email->getSubject())->toBe($subject)
        ->and($email->getHtmlBody())->toContain($button)->toContain("lang=\"{$language}\"")
        ->and($email->getTextBody())->toContain($button);
})->with([
    ['id', 'en', 'Buat kata sandi baru', 'Buat kata sandi baru'],
    ['en', 'id', 'Set a new password', 'Set a new password'],
]);

test('the link in the email sets a new password', function () {
    $user = User::factory()->createOne();
    $this->post('/forgot-password', ['email' => $user->email]);
    $link = linkIn(sentEmails()[0]);

    $this->get($link)->assertOk();
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
    $this->post('/reset-password', [
        'token' => basename((string) parse_url($link, PHP_URL_PATH)),
        'email' => $query['email'],
        'password' => 'a new password',
        'password_confirmation' => 'a new password',
    ])->assertSessionHasNoErrors()->assertRedirect('/login');

    $this->post('/login', ['email' => $user->email, 'password' => 'a new password']);
    $this->assertAuthenticatedAs($user);
});
