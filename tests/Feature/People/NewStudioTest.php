<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\PrivacyText;
use App\Modules\People\Data\Role;
use Inertia\Testing\AssertableInertia as Assert;

// A new studio has no location: the owner makes an account first, and then adds the locations.

test('without a location, a person signs up and selects the home location later', function () {
    $this->post('/register', [
        'name' => 'Dewi Anggraini',
        'email' => 'dewi@example.com',
        'phone' => '0812 5550 0142',
        'home_location_id' => null,
        'password' => 'a new password',
        'consent' => PrivacyText::VERSION,
    ])->assertSessionHasNoErrors()->assertRedirect('/email/verify');

    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.home_location_id', null)
        ->where('locations', []));
    $this->patch('/settings/profile', ['name' => 'Dewi', 'email' => 'dewi@example.com'])->assertSessionHasNoErrors();
});

test('without a location, a person who gives consent becomes a member', function () {
    $this->actingAs(User::factory()->withRoles([])->withoutConsent()->createOne());

    $this->post('/consent', ['consent' => PrivacyText::VERSION, 'home_location_id' => 5])->assertRedirect('/schedule');

    expect($this->get('/schedule')->inertiaProps('auth.roles'))->toBe(['member']);
});

test('without a location, the staff adds a member without a home location', function () {
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());

    $this->post('/members', [
        'name' => 'Sari Utami',
        'email' => 'sari@example.com',
        'phone' => '0812 5550 0188',
        'home_location_id' => null,
        'language' => 'id',
    ])->assertSessionHasNoErrors();

    $member = User::query()->where('email', 'sari@example.com')->sole();
    expect($this->get("/members/{$member->id}")->inertiaProps('member.homeLocationId'))->toBeNull();
});
