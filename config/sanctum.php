<?php

use Laravel\Sanctum\Sanctum;

return [
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost')),

    'guard' => ['web'],

    'expiration' => env('SANCTUM_TOKEN_EXPIRATION_MINUTES', null),

    'middleware' => [
        'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
    ],
];
