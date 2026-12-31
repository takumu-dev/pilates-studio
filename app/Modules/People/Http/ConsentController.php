<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Concerns\ConsentValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Actions\JoinAsMember;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindConsent;
use App\Modules\Places\Queries\ListLocations;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ValidatedInput;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page for a member who has an account but gave no consent to the privacy text of today. A
 * person without a role, for example after the work in the studio, becomes a member here.
 */
final class ConsentController extends Controller
{
    use ConsentValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly FindAccess $findAccess,
        private readonly FindConsent $findConsent,
    ) {}

    public function show(#[CurrentUser] User $user, ListLocations $listLocations): RedirectResponse|Response
    {
        if (! $this->isNecessary($user)) {
            return redirect(config()->string('fortify.home'));
        }

        return Inertia::render('people/Consent', [
            'privacyVersion' => PrivacyText::VERSION,
            'isNewText' => $this->findConsent->get($user->id) !== null,
            'locations' => $user->home_location_id === null ? $listLocations->get() : null,
        ]);
    }

    public function store(Request $request, #[CurrentUser] User $user, JoinAsMember $joinAsMember): RedirectResponse
    {
        if ($this->isNecessary($user)) {
            $data = new ValidatedInput($request->validate([
                'consent' => $this->consentRules(),
                'home_location_id' => $user->home_location_id === null ? $this->homeLocationRules() : ['exclude'],
            ]));

            $joinAsMember->handle($user->id, $user->home_location_id ?? $this->homeLocationIn($data));
        }

        return redirect()->intended(config()->string('fortify.home'));
    }

    private function isNecessary(User $user): bool
    {
        return $this->findAccess->get($user->id)->usesMemberPages()
            && $this->findConsent->get($user->id)?->isCurrent() !== true;
    }
}
