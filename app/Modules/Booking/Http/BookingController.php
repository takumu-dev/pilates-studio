<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Actions\BookSpot;
use App\Modules\Booking\Queries\ListTakenSpots;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Queries\CountCredits;
use App\Modules\Places\Queries\FindRoom;
use App\Modules\Schedule\Queries\FindSession;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class BookingController extends Controller
{
    public function create(
        int $session,
        #[CurrentUser] User $member,
        FindSession $findSession,
        FindRoom $findRoom,
        ListTakenSpots $listTakenSpots,
        CountCredits $countCredits,
    ): Response {
        $sessionData = $findSession->get($session);
        $takenSpots = $listTakenSpots->get($session);

        return Inertia::render('booking/ChooseSpot', [
            'session' => $sessionData,
            'hasStarted' => $sessionData->startsAt->isPast(),
            'room' => $findRoom->get($sessionData->roomId),
            'takenSpotIds' => array_keys($takenSpots),
            'ownSpotId' => array_find_key($takenSpots, fn (int $memberId): bool => $memberId === $member->id),
            'credits' => $countCredits->get($member->id, CreditKind::Group),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(
        int $session,
        BookSpotRequest $request,
        #[CurrentUser] User $member,
        BookSpot $bookSpot,
    ): RedirectResponse {
        $spot = $bookSpot->handle($session, $request->integer('version'), $request->integer('spot_id'), $member->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('booking.booked', ['spot' => $spot->label]),
        ]);

        return to_route('bookings.create', $session);
    }
}
