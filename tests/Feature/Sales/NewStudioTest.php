<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\People\Data\Role;

test('in a studio without a location, an owner first makes a location', function () {
    $member = User::factory()->createOne();
    $this->actingAs(User::factory()->withRoles(Role::Owner)->withTwoFactor()->createOne());

    $this->get('/products')->assertOk();
    $this->get('/products/new')->assertRedirect('/locations');
    $this->get('/sales')->assertOk();
    $this->get("/sales/new/{$member->id}")->assertRedirect('/locations');
    $this->get('/members')->assertOk();
    expect($this->get("/members/{$member->id}")->inertiaProps())->toMatchArray(['credits' => [], 'invoices' => []]);
});
