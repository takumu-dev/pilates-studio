<?php

declare(strict_types=1);

namespace App\Modules\Messages\Jobs;

use App\Models\User;
use App\Modules\Messages\Data\Message;
use App\Modules\Messages\Mail\MessageEmail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Reads the address and the language when the email goes out, because the person can change them. The
 * job is encrypted, because a message can have a link that sets a new password.
 */
final class SendEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    /**
     * The queue gives a job that takes 90 seconds to a different process, and the email then goes out
     * two times. The time here must be shorter.
     */
    public int $timeout = 60;

    public function __construct(
        private readonly int $personId,
        private readonly Message $message,
    ) {}

    /**
     * @return list<int> the seconds before each new try. The last try is after about four hours.
     */
    public function backoff(): array
    {
        return [60, 5 * 60, 15 * 60, 60 * 60, 3 * 60 * 60];
    }

    public function handle(): void
    {
        $person = User::query()->find($this->personId);

        if ($person === null || ! $this->message->isUseful($person->email)) {
            return;
        }

        // Without the name: a stranger can put a link in the name of a new account.
        Mail::to($person->email)->locale($person->language->value)->send(new MessageEmail($this->message));
    }
}
