<?php

declare(strict_types=1);

namespace App\Modules\Messages\Actions;

use App\Modules\Messages\Data\Message;
use App\Modules\Messages\Jobs\SendEmail;
use App\Modules\Messages\Models\OneTimeMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * Sends one message to a person, in the language of this person. A failed email does not stop the caller.
 *
 * Call it inside the transaction of the change that it tells about. The queue is in the same database:
 * if the change fails, no email goes out, and if the application stops, no email is lost.
 *
 * A task that finds the same people again gives the occasion, for example "session 12". A person gets
 * each kind of message one time for each occasion.
 */
final readonly class SendMessage
{
    public function handle(int $personId, Message $message, ?string $occasion = null): void
    {
        DB::transaction(function () use ($personId, $message, $occasion): void {
            if ($occasion !== null && OneTimeMessage::query()->insertOrIgnore([
                'person_id' => $personId,
                'kind' => $message->kind()->value,
                'occasion' => $occasion,
            ]) === 0) {
                return;
            }

            Queue::push(new SendEmail($personId, $message));
        });
    }
}
