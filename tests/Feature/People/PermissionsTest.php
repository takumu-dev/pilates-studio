<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Sales\Models\InvoiceFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\SessionFactory;
use Inertia\Testing\AssertableInertia as Assert;

// One row for each action that has a page: who can do it. A new page adds its row.

dataset('permissions', [
    'see the team' => ['GET', '/team', [Role::Owner, Role::Manager]],
    'open the form for a new person' => ['GET', '/team/new', [Role::Owner, Role::Manager]],
    'add a staff user or an instructor' => ['POST', '/team', [Role::Owner, Role::Manager]],
    'open the form for a change' => ['GET', '/team/{person}', [Role::Owner, Role::Manager]],
    'change the roles of a person' => ['PUT', '/team/{person}', [Role::Owner, Role::Manager]],
    'remove a person from the team' => ['DELETE', '/team/{person}', [Role::Owner, Role::Manager]],
    'send an invitation again' => ['POST', '/team/{person}/invitation', [Role::Owner, Role::Manager]],
    'see the history' => ['GET', '/history', [Role::Owner]],
    'see the locations and rooms' => ['GET', '/locations', [Role::Owner, Role::Manager]],
    'open the form for a new location' => ['GET', '/locations/new', [Role::Owner]],
    'add a location' => ['POST', '/locations', [Role::Owner]],
    'open the form for a location' => ['GET', '/locations/{location}', [Role::Owner]],
    'change a location' => ['PUT', '/locations/{location}', [Role::Owner]],
    'open the room map of a new room' => ['GET', '/locations/{location}/rooms/new', [Role::Owner, Role::Manager]],
    'add a room' => ['POST', '/locations/{location}/rooms', [Role::Owner, Role::Manager]],
    'open the room map for a change' => ['GET', '/locations/rooms/{room}', [Role::Owner, Role::Manager]],
    'change a room map' => ['PUT', '/locations/rooms/{room}', [Role::Owner, Role::Manager]],
    'open the room map to book a spot' => ['GET', '/sessions/{session}/book', [Role::Member]],
    'book a spot for oneself' => ['POST', '/sessions/{session}/bookings', [Role::Member]],
    'see the sales' => ['GET', '/sales', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'choose a member for a sale' => ['GET', '/sales/new', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'open the page of a sale' => ['GET', '/sales/new/{member}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'sell a package' => ['POST', '/sales/new/{member}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'see a complete sale' => ['GET', '/sales/{invoice}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'see the products' => ['GET', '/products', [Role::Owner]],
    'open the form for a new product' => ['GET', '/products/new', [Role::Owner]],
    'add a product' => ['POST', '/products', [Role::Owner]],
    'open the form for a change of a product' => ['GET', '/products/{product}', [Role::Owner]],
    'change a product' => ['PUT', '/products/{product}', [Role::Owner]],
    'stop the sale of a product' => ['DELETE', '/products/{product}/sale', [Role::Owner]],
    'start the sale of a product again' => ['PUT', '/products/{product}/sale', [Role::Owner]],
    'see the own invoices' => ['GET', '/invoices', [Role::Member]],
    'see the schedule' => ['GET', '/schedule', Role::cases()],
]);

test('only the roles with the permission can do this', function (string $method, string $path, array $permitted) {
    $kemang = LocationFactory::new()->createOne()->id;

    foreach (Role::cases() as $role) {
        $user = User::factory()->withRoles($role, $kemang)->withTwoFactor()->createOne();
        $status = $this->actingAs($user)->call($method, strtr($path, [
            '{person}' => User::factory()->invited()->withRoles(Role::Instructor, $kemang)->createOne()->id,
            '{session}' => SessionFactory::new()->createOne()->id,
            '{location}' => $kemang,
            '{room}' => RoomFactory::new()->createOne(['location_id' => $kemang])->id,
            '{member}' => User::factory()->createOne()->id,
            '{product}' => ProductFactory::new()->validAt($kemang)->createOne()->id,
            '{invoice}' => InvoiceFactory::new()->createOne(['location_id' => $kemang])->id,
        ]))->getStatusCode();

        // An empty form goes back with its errors, and this is not a refusal of the permission.
        expect($status === 403)->toBe(! in_array($role, $permitted, true), "{$role->value}: {$status}");
        expect($status)->not->toBe(404)->toBeLessThan(500);
    }
})->with('permissions');

test('a visitor goes to the sign-in page', function (string $method, string $path) {
    $this->call($method, preg_replace('/\{\w+\}/', '1', $path))->assertRedirect('/login');
})->with('permissions');

test('a person with two roles can do what each role can do', function () {
    $user = User::factory()->withRoles([Role::Owner, Role::Member])->withTwoFactor()->createOne();
    $session = SessionFactory::new()->createOne();

    $this->actingAs($user)->get('/history')->assertOk();
    $this->actingAs($user)->get("/sessions/{$session->id}/book")->assertOk();
});

test('a new account is a member', function () {
    $this->post('/register', [
        'name' => 'Dewi Anggraini',
        'email' => 'dewi@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->get('/schedule')->assertRedirect('/email/verify');
    $user = User::query()->where('email', 'dewi@example.com')->sole();
    $user->markEmailAsVerified();
    $this->actingAs($user)->get('/schedule')->assertInertia(fn (Assert $page) => $page
        ->where('auth.roles', ['member'])
        ->where('auth.permissions', ['book_for_self', 'see_own_invoices']));
});

test('the page for a refusal says which roles can open it', function () {
    $user = User::factory()->withRoles(Role::FrontDesk, LocationFactory::new()->createOne()->id)->createOne();

    $this->actingAs($user)->get('/team')->assertForbidden()->assertInertia(fn (Assert $page) => $page
        ->component('people/NoAccess')
        ->where('roles', ['owner', 'manager']));
    $this->actingAs($user)->getJson('/team')->assertForbidden()->assertJsonStructure(['message']);
});
