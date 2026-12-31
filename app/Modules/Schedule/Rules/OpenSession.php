<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Rules;

use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Data\ChangeSessionRefusal;
use App\Modules\Schedule\Models\Session;
use App\Support\Refusal;

/**
 * A session that this user can change or cancel.
 */
final readonly class OpenSession
{
    public function __construct(
        private FindAccess $findAccess,
        private FindRoom $findRoom,
        private ListTakenSpots $listTakenSpots,
    ) {}

    /**
     * Call it inside the transaction of the change. A booking holds the session, so no member can
     * book it until the end of the transaction.
     *
     * @throws Refusal
     */
    public function lock(int $userId, int $sessionId): Session
    {
        $session = Session::query()->lockForUpdate()->findOrFail($sessionId);
        $locationId = $this->findRoom->get($session->room_id)->location->id;

        if (! $this->findAccess->get($userId)->may(Permission::ManageSessions, $locationId)) {
            throw new Refusal(ChangeSessionRefusal::NotOwnLocation);
        }

        if ($session->cancelled_at !== null) {
            throw new Refusal(ChangeSessionRefusal::Cancelled);
        }

        if ($session->starts_at->isPast()) {
            throw new Refusal(ChangeSessionRefusal::Started);
        }

        if ($this->listTakenSpots->get($session->id) !== []) {
            throw new Refusal(ChangeSessionRefusal::HasBookings);
        }

        return $session;
    }
}
