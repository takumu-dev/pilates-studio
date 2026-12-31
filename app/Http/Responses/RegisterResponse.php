<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

/**
 * After the sign-up, the member first reads that there is an email with a link.
 */
final class RegisterResponse implements RegisterResponseContract
{
    /**
     * @param  Request  $request
     */
    #[\Override]
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        return $request->wantsJson() ? new JsonResponse('', 201) : to_route('verification.notice');
    }
}
