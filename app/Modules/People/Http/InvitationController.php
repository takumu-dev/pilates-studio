<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Concerns\ConsentValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Modules\People\Actions\AcceptInvitation;
use App\Modules\People\Actions\SendInvitation;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Queries\FindInvitation;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Queries\ListLocations;
use App\Support\Refusal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The pages behind the link in the invitation. The signature of the link is the proof that the
 * visitor can read the emails of this person. The three requests have the same address, because
 * the signature is for this address.
 */
final class InvitationController extends Controller
{
    use ConsentValidationRules, PasswordValidationRules;

    public function __construct(private readonly FindInvitation $findInvitation) {}

    public function show(int $person, string $hash, Request $request, ListLocations $listLocations): Response
    {
        $invitation = $this->findInvitation->get($person, $hash);
        $isReal = $invitation !== null && URL::hasCorrectSignature($request);

        if (! $isReal || ! URL::signatureHasNotExpired($request)) {
            return Inertia::render('people/InvitationExpired', [
                'canRenew' => $isReal,
                'isSent' => $request->session()->get('status') === 'invitation-sent',
            ]);
        }

        return Inertia::render('people/AcceptInvitation', [
            'invitation' => $invitation,
            'privacyVersion' => PrivacyText::VERSION,
            'needsConsent' => $invitation->needsConsent(),
            'locations' => array_values(array_filter(
                $listLocations->get(),
                fn (LocationData $location): bool => in_array($location->id, $invitation->locationIds, true),
            )),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'passwordHelp' => $this->passwordHelp(),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function accept(int $person, string $hash, Request $request, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $invitation = $this->findInvitation->get($person, $hash);
        abort_unless($invitation !== null && URL::hasValidSignature($request), 403);

        $request->validate([
            'password' => $this->passwordRules(),
            'consent' => $invitation->needsConsent() ? $this->consentRules() : ['exclude'],
        ]);
        $acceptInvitation->handle($person, $request->string('password')->value(), $invitation->needsConsent());

        Auth::loginUsingId($person);
        $request->session()->regenerate();
        $request->session()->passwordConfirmed();

        return redirect(config()->string('fortify.home'));
    }

    /**
     * Sends a new link to the address in the account. The old link must be real, but it can be too old.
     *
     * @throws Refusal
     */
    public function renew(int $person, string $hash, Request $request, SendInvitation $sendInvitation): RedirectResponse
    {
        abort_unless(URL::hasCorrectSignature($request) && $this->findInvitation->get($person, $hash) !== null, 403);

        $sendInvitation->handle($person);

        return back()->with('status', 'invitation-sent');
    }
}
