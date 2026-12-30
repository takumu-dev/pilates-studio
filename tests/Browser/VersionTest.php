<?php

declare(strict_types=1);

use App\Models\User;

test('a user sees the version of the application on the page of the account', function () {
    config(['app.version' => '12.34.56']);
    $this->actingAs(User::factory()->create());

    visit('/settings/profile')
        ->assertSee('Versi 12.34.56')
        ->assertNoJavaScriptErrors();
});

test('the page title has the name from the environment', function () {
    config(['app.name' => 'Another Studio']);

    visit('/login')->assertTitle('Masuk - Another Studio');
});
