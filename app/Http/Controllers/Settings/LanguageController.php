<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LanguageUpdateRequest;
use Illuminate\Http\RedirectResponse;

final class LanguageController extends Controller
{
    /**
     * Change the language of the user, and of the browser for the pages before the sign-in.
     */
    public function update(LanguageUpdateRequest $request): RedirectResponse
    {
        $language = $request->string('language')->value();

        $request->user()?->update(['language' => $language]);

        return back()->withCookie(cookie()->forever('language', $language));
    }
}
