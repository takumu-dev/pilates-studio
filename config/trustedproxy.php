<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Most hosts receive HTTPS in a proxy and send HTTP to the application. The
    | application believes the "X-Forwarded" headers only from these addresses.
    | The value is a list with commas, or "*" for each address.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
