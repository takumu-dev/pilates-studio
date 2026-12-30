<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\LinkMessage;
use App\Modules\Messages\Data\MessageKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

// Nothing answers on this port, so each email fails.
function breakEmail(): void
{
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.port' => 1]);
}

function repairEmail(): void
{
    config(['mail.default' => 'array']);
}

test('a failed email does not stop the request, and goes out later', function () {
    $user = User::factory()->createOne();
    breakEmail();

    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');
    expect(sentEmails())->toBe([]);

    repairEmail();
    $this->travel(2)->minutes();

    expect(sentEmails())->toHaveCount(1);
    $this->travel(1)->day();
    expect(sentEmails())->toHaveCount(1);
});

test('an email goes out after the email service was away for two hours', function () {
    $message = new LinkMessage(MessageKind::NewPassword, 'https://studio.example.com', minutes: 24 * 60);
    resolve(SendMessage::class)->handle(User::factory()->createOne()->id, $message);
    breakEmail();

    foreach (range(1, 12) as $ignored) {
        sentEmails();
        $this->travel(10)->minutes();
    }
    repairEmail();
    $this->travel(3)->hours();

    expect(sentEmails())->toHaveCount(1);
});

test('an email with a link that does not work any more does not go out', function () {
    $user = User::factory()->createOne();
    breakEmail();
    $this->post('/forgot-password', ['email' => $user->email]);

    foreach (range(1, 7) as $ignored) {
        sentEmails();
        $this->travel(10)->minutes();
    }
    repairEmail();
    $this->travel(1)->day();

    expect(sentEmails())->toBe([]);
});

test('an email for a deleted account does not go out', function () {
    Exceptions::fake();
    $user = User::factory()->createOne();
    $this->post('/forgot-password', ['email' => $user->email]);
    $user->delete();

    expect(sentEmails())->toBe([]);
    Exceptions::assertNothingReported();
});

test('an email does not go out when the transaction of the action fails', function () {
    $user = User::factory()->createOne();

    rescue(fn () => DB::transaction(function () use ($user) {
        $user->sendPasswordResetNotification('token');

        throw new RuntimeException('The action failed.');
    }), report: false);

    expect(sentEmails())->toBe([]);
});
