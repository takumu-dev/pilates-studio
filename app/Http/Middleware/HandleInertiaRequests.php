<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Texts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    #[\Override]
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    #[\Override]
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'version' => $request->user() !== null ? config('app.version') : null,
            // A browser knows "id-ID", but not "id_ID".
            'locale' => str_replace('_', '-', app()->getLocale()),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The texts of the pages. The browser keeps them until the language changes.
     *
     * @return array<string, OnceProp>
     */
    #[\Override]
    public function shareOnce(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'texts' => Inertia::once(fn (): array => Texts::all($locale))->as("texts.{$locale}"),
        ];
    }
}
