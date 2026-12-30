<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\LinkMessage;
use App\Modules\Messages\Data\MessageKind;
use Illuminate\Queue\Events\JobQueueing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Mime\Email;

beforeEach(function () {
    // A task like the reminder for a session: each minute, it finds the same members again.
    Schedule::call(function () {
        foreach (User::query()->orderBy('id')->pluck('id') as $memberId) {
            resolve(SendMessage::class)->handle(
                $memberId,
                new LinkMessage(MessageKind::EmailCheck, 'https://studio.example.com', minutes: 60),
                occasion: 'session 1',
            );
        }
    })->everyMinute();
});

function runTask(): void
{
    Artisan::call('schedule:run');
}

/**
 * @return list<string>
 */
function receivers(): array
{
    return array_map(fn (Email $email) => $email->getTo()[0]->getAddress(), sentEmails());
}

test('a time-based email goes out one time when its task runs again', function () {
    $members = User::factory()->count(2)->create();

    runTask();
    runTask();
    expect(receivers())->toBe($members->pluck('email')->all());

    $this->travel(3)->hours();
    runTask();
    expect(receivers())->toBe($members->pluck('email')->all());
});

test('after a stop of its task, a time-based email goes out one time to each member', function () {
    $members = User::factory()->count(3)->create();
    $jobs = 0;
    Event::listen(JobQueueing::class, function () use (&$jobs) {
        if (++$jobs === 2) {
            throw new RuntimeException('The task stopped.');
        }
    });

    runTask();
    expect(receivers())->toBe([$members[0]->email]);

    runTask();
    expect(receivers())->toBe($members->pluck('email')->all());
});

test('a member gets an email for each occasion, and each kind of email for an occasion', function (MessageKind $kind, string $occasion) {
    $member = User::factory()->createOne();
    $message = new LinkMessage($kind, 'https://studio.example.com', minutes: 60);

    runTask();
    resolve(SendMessage::class)->handle($member->id, $message, $occasion);

    expect(receivers())->toBe([$member->email, $member->email]);
})->with([
    'a different occasion' => [MessageKind::EmailCheck, 'session 2'],
    'a different kind' => [MessageKind::NewPassword, 'session 1'],
]);

test('a member who got a time-based email can delete the account', function () {
    $member = User::factory()->createOne();
    runTask();

    $this->actingAs($member)->delete('/settings/profile', ['password' => 'password'])->assertRedirect('/');

    $this->post('/login', ['email' => $member->email, 'password' => 'password']);
    $this->assertGuest();
});
