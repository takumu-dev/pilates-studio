<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\People\Queries\FindAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An owner or a manager without two-factor sign-in can open only the page that sets it up.
 */
final readonly class RequireTwoFactor
{
    /** The page itself, and what a user needs to reach it or to leave. */
    private const array OPEN_ROUTES = ['two-factor-setup.*', 'password.confirm*', 'language.update', 'logout'];

    public function __construct(private FindAccess $findAccess) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user === null
            || $user->hasEnabledTwoFactorAuthentication()
            || $request->routeIs(...self::OPEN_ROUTES)
            || ! $this->findAccess->get($user->id)->needsTwoFactor()
        ) {
            return $next($request);
        }

        return to_route('two-factor-setup.show');
    }
}
