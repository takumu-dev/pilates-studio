<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/**
 * After this, the back button of a shared computer does not show the pages of the last user.
 */
final class LogoutResponse implements LogoutResponseContract
{
    /**
     * @param  Request  $request
     */
    #[\Override]
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        Inertia::clearHistory();

        return $request->wantsJson() ? new JsonResponse('', 204) : redirect('/');
    }
}
