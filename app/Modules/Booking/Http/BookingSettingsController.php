<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Actions\SaveBookingSettings;
use App\Modules\Booking\Queries\FindBookingSettings;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class BookingSettingsController extends Controller
{
    public function edit(FindBookingSettings $findSettings): Response
    {
        return Inertia::render('booking/Settings', [
            'settings' => $findSettings->get(),
            'maxCancelHours' => BookingSettingsRequest::MAX_CANCEL_HOURS,
            'maxDaysAhead' => BookingSettingsRequest::MAX_DAYS_AHEAD,
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(BookingSettingsRequest $request, #[CurrentUser] User $user, SaveBookingSettings $saveSettings): RedirectResponse
    {
        $saveSettings->handle($user->id, $request->settings());
        Inertia::flash('toast', ['type' => 'success', 'message' => Lang::string('booking.settings.saved')]);

        return to_route('booking-settings.edit');
    }
}
