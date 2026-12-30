<?php

declare(strict_types=1);

use App\Models\User;

test('only a signed-in user gets the version', function () {
    $this->get('/login')->assertInertia(fn ($page) => $page->where('version', null));

    $this->actingAs(User::factory()->create())->get('/settings/profile')
        ->assertInertia(fn ($page) => $page->where('version', config('app.version')));
});
