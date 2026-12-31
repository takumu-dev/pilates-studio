<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Actions;

use App\Modules\Schedule\Rules\OpenSession;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * A cancelled session stays in the schedule, but it does not block the room or the instructor.
 */
final readonly class CancelSession
{
    public function __construct(private OpenSession $openSession) {}

    /**
     * @param  int  $version  the version of the session that the user cancels
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $sessionId, int $version): void
    {
        DB::transaction(function () use ($userId, $sessionId, $version): void {
            $session = $this->openSession->lock($userId, $sessionId, $version);
            $session->fill(['cancelled_at' => now(), 'version' => $session->version + 1])->save();
        });
    }
}
