<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Modules\People\Data\Permission;
use App\Modules\People\Data\Role;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Data\LocationData;
use App\Modules\Places\Queries\ListLocations;
use App\Support\Texts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;

final class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly FindAccess $findAccess,
        private readonly ListLocations $listLocations,
    ) {}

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
     * Determines the current asset version. With a different version, the browser loads the page again
     * and does not use the pages that it kept. A change of the language needs this too: if not, the
     * back button shows a page in the old language.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    #[\Override]
    public function version(Request $request): string
    {
        return parent::version($request).app()->getLocale();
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
            'locale' => app()->getLocale(),
            'auth' => [
                'user' => $request->user(),
                ...$this->access($request->user()),
            ],
        ];
    }

    /**
     * What the pages show and hide. The server also refuses what a page hides.
     *
     * @return array{roles: list<Role>, permissions: list<Permission>, locations: list<LocationData>}
     */
    private function access(?User $user): array
    {
        if ($user === null) {
            return ['roles' => [], 'permissions' => [], 'locations' => []];
        }

        $access = $this->findAccess->get($user->id);

        return [
            'roles' => $access->roles,
            'permissions' => array_values(array_filter(Permission::cases(), $access->may(...))),
            // The own locations. An owner has all locations, and the page says this.
            'locations' => $access->locationIds === [] ? [] : array_values(array_filter(
                $this->listLocations->get(),
                fn (LocationData $location): bool => in_array($location->id, $access->locationIds, true),
            )),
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
