<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\People\Data\Permission;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Modules\People\Queries\FindConsent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A member uses the application only after the consent to the privacy text of today. A person who
 * works in the studio can always do the work: this person needs the consent only for the pages of
 * a member.
 */
final readonly class RequireConsent
{
    /** The page itself, the privacy text, and what a user needs to reach them or to leave. */
    private const array OPEN_ROUTES = [
        'consent.*', 'privacy', 'home', 'language.update', 'logout', 'verification.*', 'password.confirm*', 'invitations.*',
    ];

    public function __construct(
        private FindAccess $findAccess,
        private FindConsent $findConsent,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $request->routeIs(...self::OPEN_ROUTES) || ! $this->isForMember($user->id, $request)) {
            return $next($request);
        }

        return $this->findConsent->get($user->id)?->isCurrent() === true
            ? $next($request)
            : redirect()->guest(route('consent.show'));
    }

    private function isForMember(int $userId, Request $request): bool
    {
        $access = $this->findAccess->get($userId);

        if ($access->teamRoles() === []) {
            return true;
        }

        return $access->has(Role::Member)
            && in_array('can:'.Permission::BookForSelf->value, $request->route()?->gatherMiddleware() ?? [], true);
    }
}
