<?php

/*
 * Only super admins use Laravel's auth guard (parent DB `sa_admins`).
 * Store staff and customers sign in per store, through their own services:
 *   - staff:     App\Support\StaffAuth    (POS name/code + PIN, grant in client_users)
 *   - customers: App\Support\CustomerAuth (member code/name + email OTP, cookie per store)
 */
return [

    'defaults' => [
        'guard' => 'admin',
        'passwords' => null,
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\SuperAdmin::class,
        ],
    ],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
