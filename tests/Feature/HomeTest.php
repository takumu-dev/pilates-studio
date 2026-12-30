<?php

declare(strict_types=1);

test('visitors can open the home page', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
