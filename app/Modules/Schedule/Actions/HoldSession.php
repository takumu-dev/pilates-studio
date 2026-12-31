<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Actions;

use App\Modules\Schedule\Data\SessionData;
use App\Modules\Schedule\Models\Session;
use App\Modules\Schedule\Queries\FindSession;

/**
 * Until the end of the transaction, nobody can change or cancel the session. More than one
 * transaction can hold it at the same time. Use the data that this call returns: older data can be
 * wrong.
 */
final readonly class HoldSession
{
    public function __construct(private FindSession $findSession) {}

    public function handle(int $sessionId): SessionData
    {
        Session::query()->sharedLock()->findOrFail($sessionId);

        return $this->findSession->get($sessionId);
    }
}
