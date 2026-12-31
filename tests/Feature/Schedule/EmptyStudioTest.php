<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Inertia\Testing\AssertableInertia as Page;

test('the pages open when there is no location', function (Role $role, string $address, string $component) {
    $this->actingAs(User::factory()->withRoles($role)->withTwoFactor()->createOne());

    $this->get($address)->assertInertia(fn (Page $page) => $page
        ->component($component)
        ->where('locationId', null)
        ->where('locations', []));
})->with([
    [Role::Member, '/schedule', 'schedule/Schedule'],
    [Role::Owner, '/schedule', 'schedule/Week'],
    [Role::Owner, '/sessions/new', 'schedule/NewClass'],
]);
