<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;
use Database\Factories\Modules\Places\Models\LocationFactory;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->kemang = LocationFactory::new()->createOne(['name' => 'Kemang'])->id;
    $this->dago = LocationFactory::new()->createOne(['name' => 'Dago'])->id;
    $this->owner = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne(['name' => 'Larasati Hadi']);
    $this->manager = User::factory()->withRoles(Role::Manager, $this->kemang)->withTwoFactor()->createOne(['name' => 'Bima Santoso']);
});

/**
 * @return array<string, array{roles: list<string>, locationIds: list<int>, canChange: bool, canChangeRoles: bool}>
 */
function teamOf(User $user): array
{
    return array_column(test()->actingAs($user)->get('/team')->assertOk()->inertiaProps('team'), null, 'name');
}

function addPerson(User $user, array $roles, array $locations, string $email = 'dimas@example.com'): TestResponse
{
    return test()->actingAs($user)->from('/team/new')->post('/team', [
        'name' => 'Dimas Prakoso',
        'email' => $email,
        'phone' => '0812 5550 0175',
        'roles' => $roles,
        'locations' => $locations,
    ]);
}

test('an owner adds a person with each role', function (string $role) {
    addPerson($this->owner, [$role], [$this->kemang])
        ->assertRedirect('/team')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Undangan dikirim.']);

    expect(teamOf($this->owner)['Dimas Prakoso'])->toMatchArray([
        'roles' => [$role],
        // An owner has all locations.
        'locationIds' => $role === 'owner' ? [] : [$this->kemang],
    ]);
})->with(['owner', 'manager', 'front_desk', 'instructor']);

test('one person can have more than one role and more than one location', function () {
    addPerson($this->owner, ['instructor', 'front_desk'], [$this->dago, $this->kemang]);

    expect(teamOf($this->owner)['Dimas Prakoso'])->toMatchArray([
        'roles' => ['front_desk', 'instructor'],
        'locationIds' => [$this->kemang, $this->dago],
    ]);
});

test('a manager adds a front desk user or an instructor for the own location', function (string $role) {
    addPerson($this->manager, [$role], [$this->kemang])->assertRedirect('/team');

    expect(teamOf($this->manager)['Dimas Prakoso'])->toMatchArray(['roles' => [$role], 'locationIds' => [$this->kemang]]);
})->with(['front_desk', 'instructor']);

test('a manager adds no manager and no owner', function (array $roles) {
    addPerson($this->manager, $roles, [$this->kemang])
        ->assertRedirect('/team/new')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Hanya pemilik yang bisa menambah atau mengubah manajer dan pemilik.']);

    expect(teamOf($this->owner))->not->toHaveKey('Dimas Prakoso')
        ->and(sentEmails())->toBe([]);
})->with([[['manager']], [['owner']], [['front_desk', 'manager']]]);

test('a manager adds nobody for a different location', function () {
    addPerson($this->manager, ['instructor'], [$this->kemang, $this->dago])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Anda hanya bisa mengatur tim di lokasi Anda.']);

    expect(teamOf($this->owner))->not->toHaveKey('Dimas Prakoso');
});

test('the form refuses wrong values', function (array $values, string $field) {
    $this->actingAs($this->owner)->post('/team', [
        'name' => 'Dimas Prakoso',
        'email' => 'dimas@example.com',
        'phone' => '0812 5550 0175',
        'roles' => ['instructor'],
        'locations' => [$this->kemang],
        ...$values,
    ])->assertSessionHasErrors($field);

    expect(teamOf($this->owner))->not->toHaveKey('Dimas Prakoso');
})->with([
    'no role' => [['roles' => []], 'roles'],
    'the role of a member' => [['roles' => ['member']], 'roles.0'],
    'an unknown role' => [['roles' => ['boss']], 'roles.0'],
    'no location' => [['locations' => []], 'locations'],
    'an unknown location' => [['locations' => [999999]], 'locations.0'],
    'no telephone number' => [['phone' => ''], 'phone'],
    'a text as telephone number' => [['phone' => 'call me'], 'phone'],
    'a wrong email address' => [['email' => 'dimas'], 'email'],
]);

test('a manager sees the people of the own locations, and no owner', function () {
    User::factory()->withRoles(Role::Manager, $this->dago)->createOne(['name' => 'Nia Kartika']);
    User::factory()->withRoles(Role::Instructor, $this->kemang, $this->dago)->createOne(['name' => 'Ayu Lestari']);
    User::factory()->createOne(['name' => 'Dewi Anggraini']);

    expect(array_keys(teamOf($this->manager)))->toBe(['Bima Santoso', 'Ayu Lestari'])
        ->and(array_keys(teamOf($this->owner)))->toBe(['Larasati Hadi', 'Bima Santoso', 'Nia Kartika', 'Ayu Lestari']);
});

test('a manager cannot open or change a person outside the own locations', function () {
    $person = User::factory()->withRoles(Role::Instructor, $this->dago)->createOne()->id;
    $body = ['roles' => ['instructor'], 'locations' => [$this->kemang]];

    $this->actingAs($this->manager)->get("/team/{$person}")->assertNotFound();
    $this->actingAs($this->manager)->put("/team/{$person}", $body)->assertNotFound();
    $this->actingAs($this->manager)->delete("/team/{$person}")->assertNotFound();
    $this->actingAs($this->manager)->post("/team/{$person}/invitation")->assertNotFound();
});

test('a manager cannot change a manager of the same location', function () {
    $other = User::factory()->withRoles(Role::Manager, $this->kemang)->createOne(['name' => 'Nia Kartika']);

    $this->actingAs($this->manager)->get("/team/{$other->id}")->assertForbidden();
    $this->actingAs($this->manager)->delete("/team/{$other->id}")->assertForbidden();
    // Also not the own account.
    $this->actingAs($this->manager)->put("/team/{$this->manager->id}", ['roles' => ['front_desk'], 'locations' => [$this->kemang]])
        ->assertForbidden();

    expect(teamOf($this->owner)['Nia Kartika']['roles'])->toBe(['manager']);
});

test('a manager changes only the own location of a person who also works at a different one', function () {
    $ayu = User::factory()->withRoles(Role::Instructor, $this->kemang, $this->dago)->createOne(['name' => 'Ayu Lestari']);

    // The role is also for the other location.
    $this->actingAs($this->manager)->put("/team/{$ayu->id}", ['roles' => ['instructor', 'front_desk'], 'locations' => [$this->kemang]])
        ->assertInertiaFlash('toast.type', 'error');
    expect(teamOf($this->manager)['Ayu Lestari'])->toMatchArray(['roles' => ['instructor'], 'canChangeRoles' => false]);

    // The same role is not a change, and the other location stays.
    $this->actingAs($this->manager)->put("/team/{$ayu->id}", ['roles' => ['instructor'], 'locations' => [$this->kemang]])
        ->assertInertiaFlash('toast.type', 'success');
    expect(teamOf($this->owner)['Ayu Lestari']['locationIds'])->toBe([$this->kemang, $this->dago]);

    $this->actingAs($this->manager)->delete("/team/{$ayu->id}")->assertRedirect('/team');
    expect(teamOf($this->owner)['Ayu Lestari'])->toMatchArray(['roles' => ['instructor'], 'locationIds' => [$this->dago]]);
});

test('an owner changes the role and the location of a person', function () {
    $rani = User::factory()->withRoles([Role::FrontDesk, Role::Member], $this->kemang)->createOne(['name' => 'Rani Wijaya']);

    $this->actingAs($this->owner)->put("/team/{$rani->id}", ['roles' => ['manager'], 'locations' => [$this->dago]])
        ->assertRedirect('/team');

    expect(teamOf($this->owner)['Rani Wijaya'])->toMatchArray(['roles' => ['manager'], 'locationIds' => [$this->dago]]);
    // The person is also a member, and stays one.
    $this->actingAs($rani)->get('/settings/two-factor')->assertRedirect('/user/confirm-password');
    $this->actingAs($rani)->withSession(['auth.password_confirmed_at' => time()])->get('/settings/two-factor')
        ->assertInertia(fn (Assert $page) => $page->where('auth.roles', ['manager', 'member']));
});

test('a person who leaves the team immediately has no access', function () {
    $person = User::factory()->withRoles(Role::Manager, $this->kemang)->withTwoFactor()->createOne(['name' => 'Nia Kartika']);
    $this->actingAs($person)->get('/team')->assertOk();

    $this->actingAs($this->owner)->delete("/team/{$person->id}")->assertRedirect('/team');

    expect(teamOf($this->owner))->not->toHaveKey('Nia Kartika');
    $this->actingAs($person)->get('/team')->assertForbidden();
});

test('the last owner stays an owner', function () {
    $this->actingAs($this->owner)->delete("/team/{$this->owner->id}")
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Studio harus punya minimal satu pemilik.']);
    expect(teamOf($this->owner)['Larasati Hadi']['roles'])->toBe(['owner']);

    // A person who did not accept the invitation cannot do the work of the owner.
    User::factory()->invited()->withRoles(Role::Owner)->createOne();
    $this->actingAs($this->owner)->delete("/team/{$this->owner->id}")->assertInertiaFlash('toast.type', 'error');

    $second = User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne();
    $this->actingAs($this->owner)->delete("/team/{$this->owner->id}")->assertInertiaFlash('toast.type', 'success');
    expect(teamOf($second))->not->toHaveKey('Larasati Hadi');
});

test('a member who becomes an instructor keeps the account', function () {
    $member = User::factory()->createOne(['name' => 'Dewi Anggraini', 'email' => 'dewi@example.com']);

    addPerson($this->manager, ['instructor'], [$this->kemang], 'Dewi@example.com')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Orang ini sudah punya akun. Perannya langsung berlaku.']);

    expect(teamOf($this->manager)['Dewi Anggraini']['roles'])->toBe(['instructor'])
        ->and(sentEmails())->toBe([]);
    $this->actingAs($member)->get('/schedule')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.name', 'Dewi Anggraini')
        ->where('auth.roles', ['instructor', 'member']));
});

test('an account with an email address that nobody confirmed gets no role', function () {
    User::factory()->unverified()->createOne(['email' => 'dimas@example.com']);

    addPerson($this->owner, ['manager'], [$this->kemang])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Akun dengan email ini belum dikonfirmasi. Minta orang ini mengonfirmasi emailnya dulu.']);
});

test('a person of the team is not added a second time', function () {
    addPerson($this->owner, ['instructor'], [$this->kemang]);

    foreach ([$this->manager, $this->owner] as $user) {
        addPerson($user, ['front_desk'], [$this->kemang])
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Orang dengan email ini sudah ada di tim.']);
    }

    expect(teamOf($this->owner)['Dimas Prakoso']['roles'])->toBe(['instructor']);
});

test('a manager adds the own location to a person who works at a different one, but changes no role', function () {
    addPerson($this->owner, ['instructor'], [$this->dago]);

    addPerson($this->manager, ['front_desk'], [$this->kemang])->assertInertiaFlash('toast.type', 'error');
    expect(teamOf($this->owner)['Dimas Prakoso'])->toMatchArray(['roles' => ['instructor'], 'locationIds' => [$this->dago]]);

    addPerson($this->manager, ['instructor'], [$this->kemang])->assertInertiaFlash('toast.type', 'success');
    expect(teamOf($this->owner)['Dimas Prakoso'])->toMatchArray([
        'roles' => ['instructor'],
        'locationIds' => [$this->kemang, $this->dago],
    ])->and(sentEmails())->toHaveCount(1);
});

test('a manager cannot add a manager or an owner of a different location to the own one', function (Role $role) {
    // An owner has no own location, because all locations are own.
    $locations = $role === Role::Owner ? [] : [$this->dago];
    User::factory()->withRoles($role, ...$locations)->createOne(['email' => 'dimas@example.com', 'name' => 'Dimas Prakoso']);

    addPerson($this->manager, ['instructor'], [$this->kemang])->assertInertiaFlash('toast.type', 'error');
    expect(teamOf($this->owner)['Dimas Prakoso']['roles'])->toBe([$role->value]);
})->with([[Role::Manager], [Role::Owner]]);
