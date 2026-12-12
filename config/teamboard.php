<?php

return [
    'admin' => [
        'name' => env('TEAMBOARD_ADMIN_NAME', 'TeamBoard Administrator'),
        'email' => env('TEAMBOARD_ADMIN_EMAIL', 'admin@teamboard.test'),
        'password' => env('TEAMBOARD_ADMIN_PASSWORD'),
    ],
    'demo' => [
        'password' => env('TEAMBOARD_DEMO_PASSWORD'),
    ],
];
