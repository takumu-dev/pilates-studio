<?php

test('visitors can open the home page', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});
