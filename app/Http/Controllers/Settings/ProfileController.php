<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    private const string FOREIGN_KEY_VIOLATION = '23503';

    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            // Without the lock, a link for the old address can confirm the new address.
            User::query()->lockForUpdate()->findOrFail($user->id);
            $user->refresh()->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('settings.profile_updated')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile. The database refuses it when other data needs the user.
     *
     * @throws Refusal
     */
    public function destroy(ProfileDeleteRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        try {
            DB::transaction(fn () => $user->delete());
        } catch (QueryException $error) {
            throw $error->getCode() === self::FOREIGN_KEY_VIOLATION
                ? new Refusal(DeleteProfileRefusal::AccountInUse)
                : $error;
        }

        // logout() saves the user, and this makes the deleted user again.
        Auth::logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/');
    }
}
