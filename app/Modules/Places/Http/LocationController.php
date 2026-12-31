<?php

declare(strict_types=1);

namespace App\Modules\Places\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Actions\ChangeLocation;
use App\Modules\Places\Actions\MakeLocation;
use App\Modules\Places\Data\LocationWithRooms;
use App\Modules\Places\Queries\FindLocation;
use App\Modules\Places\Queries\ListLocationsWithRooms;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class LocationController extends Controller
{
    public function index(#[CurrentUser] User $user, FindAccess $findAccess, ListLocationsWithRooms $listLocations): Response
    {
        $access = $findAccess->get($user->id);

        return Inertia::render('places/Locations', [
            'locations' => array_values(array_filter(
                $listLocations->get(),
                fn (LocationWithRooms $location): bool => $access->worksAt($location->id),
            )),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('places/LocationForm', ['id' => null, 'details' => null]);
    }

    /**
     * @throws Refusal
     */
    public function store(LocationRequest $request, #[CurrentUser] User $user, MakeLocation $makeLocation): RedirectResponse
    {
        $makeLocation->handle($user->id, $request->details());

        return $this->toLocations(Lang::string('places.location_made'));
    }

    public function edit(int $location, FindLocation $findLocation): Response
    {
        return Inertia::render('places/LocationForm', [
            'id' => $location,
            'details' => $findLocation->get($location),
        ]);
    }

    /**
     * @throws Refusal
     */
    public function update(int $location, LocationRequest $request, #[CurrentUser] User $user, ChangeLocation $changeLocation): RedirectResponse
    {
        $changeLocation->handle($user->id, $location, $request->details());

        return $this->toLocations(Lang::string('places.location_changed'));
    }

    private function toLocations(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('locations.index');
    }
}
