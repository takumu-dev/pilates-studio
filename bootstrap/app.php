<?php

declare(strict_types=1);

use App\Http\Controllers\NoAccessController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireConsent;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SetLanguage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLanguage::class,
            HandleInertiaRequests::class,
            RequireTwoFactor::class,
            RequireConsent::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // A new password ends the sign-ins on all other devices.
        $middleware->authenticateSessions();
        // A user who is signed in and opens the page for the sign-in.
        $middleware->redirectUsersTo(fn (): string => config()->string('fortify.home'));
        // The page for an old form or for too many tries is also in the language of the user.
        $middleware->prependToPriorityList(ShareErrorsFromSession::class, SetLanguage::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(new NoAccessController()->__invoke(...));
    })->create();
