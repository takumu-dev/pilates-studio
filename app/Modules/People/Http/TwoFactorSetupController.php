<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Queries\FindAccess;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;

/**
 * An owner or a manager without two-factor sign-in can open only this page.
 */
final class TwoFactorSetupController extends Controller
{
    public function show(#[CurrentUser] User $user, FindAccess $findAccess, EnableTwoFactorAuthentication $enable): Response|RedirectResponse
    {
        if ($user->hasEnabledTwoFactorAuthentication()) {
            return to_route('security.edit');
        }

        // This makes the key. It has no effect until the user confirms it with a code.
        $enable($user);

        return Inertia::render('people/TwoFactorSetup', [
            'qrCode' => $user->twoFactorQrCodeSvg(),
            'setupKey' => Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret),
            'isRequired' => $findAccess->get($user->id)->needsTwoFactor(),
        ]);
    }

    public function store(Request $request, #[CurrentUser] User $user, ConfirmTwoFactorAuthentication $confirm): RedirectResponse
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $confirm($user, $request->string('code')->value());
        }

        return to_route('recovery-codes.show');
    }

    public function showCodes(#[CurrentUser] User $user): Response|RedirectResponse
    {
        return $user->hasEnabledTwoFactorAuthentication()
            ? Inertia::render('people/RecoveryCodes', ['codes' => $user->recoveryCodes()])
            : to_route('two-factor-setup.show');
    }

    public function renewCodes(#[CurrentUser] User $user, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $generate($user);

        return to_route('recovery-codes.show');
    }
}
