<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Booking\Models\BookingFactory;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Database\Factories\Modules\Places\Models\RoomFactory;
use Database\Factories\Modules\Places\Models\SpotFactory;
use Database\Factories\Modules\Sales\Models\InvoiceFactory;
use Database\Factories\Modules\Sales\Models\ProductFactory;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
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
    'find a member' => ['GET', '/members', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'open the form for a new member' => ['GET', '/members/new', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'add a member' => ['POST', '/members', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'see a member' => ['GET', '/members/{member}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'send an email to a member again' => ['POST', '/members/{member}/invitation', [Role::Owner, Role::Manager, Role::FrontDesk]],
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
    'check a booking' => ['GET', '/sessions/{session}/book/{spot}', [Role::Member]],
    'book a spot for oneself' => ['POST', '/sessions/{session}/bookings', [Role::Member]],
    'see the own bookings' => ['GET', '/bookings', [Role::Member]],
    'open an own booking' => ['GET', '/bookings/{ownBooking}', [Role::Member]],
    'cancel an own booking' => ['POST', '/bookings/{ownBooking}/cancel', [Role::Member]],
    'open the room map to book for a member' => ['GET', '/sessions/{session}/book-for-member', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'book for a member' => ['POST', '/sessions/{session}/member-bookings', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'open the booking of a member' => ['GET', '/member-bookings/{booking}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'cancel the booking of a member' => ['POST', '/member-bookings/{booking}/cancel', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'see the own sessions' => ['GET', '/my-sessions', [Role::Instructor]],
    'open an own session' => ['GET', '/my-sessions/{ownSession}', [Role::Instructor]],
    'record the attendance' => ['PUT', '/bookings/{booking}/attendance', [Role::Owner, Role::Manager, Role::FrontDesk, Role::Instructor]],
    'see the settings of the bookings' => ['GET', '/studio-settings', [Role::Owner]],
    'change the settings of the bookings' => ['PUT', '/studio-settings', [Role::Owner]],
    'open the form for a new class' => ['GET', '/sessions/new', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'make a class' => ['POST', '/sessions', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'open a session' => ['GET', '/sessions/{session}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'change a session' => ['PUT', '/sessions/{session}', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'cancel a session' => ['POST', '/sessions/{session}/cancel', [Role::Owner, Role::Manager, Role::FrontDesk]],
    'see the class types' => ['GET', '/class-types', [Role::Owner]],
    'add a class type' => ['POST', '/class-types', [Role::Owner]],
    'change a class type' => ['PUT', '/class-types/{type}', [Role::Owner]],
    'see the sales' => ['GET', '/sales', [Role::Owner, Role::Manager, Role::FrontDesk]],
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
        $session = SessionFactory::new()->createOne([
            'room_id' => RoomFactory::new()->createOne(['location_id' => $kemang])->id,
        ])->id;
        $status = $this->actingAs($user)->call($method, strtr($path, [
            '{person}' => User::factory()->invited()->withRoles(Role::Instructor, $kemang)->createOne()->id,
            '{member}' => User::factory()->invited()->createOne()->id,
            '{session}' => $session,
            '{ownSession}' => SessionFactory::new()->createOne(['instructor_id' => $user->id])->id,
            '{spot}' => SpotFactory::new()->createOne()->id,
            '{booking}' => BookingFactory::new()->createOne(['session_id' => $session])->id,
            '{ownBooking}' => BookingFactory::new()->createOne(['member_id' => $user->id])->id,
            '{type}' => ClassTypeFactory::new()->createOne()->id,
            '{location}' => $kemang,
            '{room}' => RoomFactory::new()->createOne(['location_id' => $kemang])->id,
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

test('the page for a refusal says which roles can open it', function () {
    $user = User::factory()->withRoles(Role::FrontDesk, LocationFactory::new()->createOne()->id)->createOne();

    $this->actingAs($user)->get('/team')->assertForbidden()->assertInertia(fn (Assert $page) => $page
        ->component('people/NoAccess')
        ->where('roles', ['owner', 'manager']));
    $this->actingAs($user)->getJson('/team')->assertForbidden()->assertJsonStructure(['message']);
});
