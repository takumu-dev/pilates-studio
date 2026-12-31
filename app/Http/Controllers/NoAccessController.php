<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\People\Data\Permission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * The page for a user who opens a page without the permission. It says which roles can open it.
 */
final class NoAccessController extends Controller
{
    /**
     * @return Response|null null for each other refusal: it gets the normal error page
     */
    public function __invoke(AccessDeniedHttpException $error, Request $request): ?Response
    {
        $cause = $error->getPrevious();
        $code = $cause instanceof AuthorizationException ? $cause->toResponse()->code() : null;
        $permission = is_string($code) ? Permission::tryFrom($code) : null;

        if ($permission === null || $request->expectsJson()) {
            return null;
        }

        return Inertia::render('people/NoAccess', ['roles' => $permission->roles()])
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_FORBIDDEN);
    }
}
