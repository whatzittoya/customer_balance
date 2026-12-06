<?php

return [
    'name' => env('APP_NAME', 'Point Member'),

    // Signs the customer QR links (and voucher QR codes). Must stay identical to
    // the value the old Slim app used, or every printed QR code stops working.
    'app_secret' => env('POINT_APP_SECRET', ''),

    'money' => [
        'symbol'    => env('MONEY_SYMBOL', 'Rp'),
        'decimals'  => (int) env('MONEY_DECIMALS', 0),
        'dec_point' => env('MONEY_DEC_POINT', ','),
        'thousands' => env('MONEY_THOUSANDS', '.'),
    ],

    // Customer one-time passwords.
    'otp' => [
        'ttl_minutes'     => 10,
        'max_attempts'    => 5,
        'resend_seconds'  => 60,
        'per_code_hour'   => 5,
        'per_ip_hour'     => 20,
    ],

    // Customer app sign-in cookie lifetime.
    'customer_session_days' => 90,

    // New, blank store databases (super admin "Create a new database").
    // driver: auto (cPanel uapi when available, else CREATE DATABASE), cpanel or mysql.
    // prefix: put in front of "pm_<slug>"; empty = the cPanel account prefix of DB_USERNAME.
    'pos_db' => [
        'driver' => env('POINT_POS_DB_DRIVER', 'auto'),
        'prefix' => env('POINT_POS_DB_PREFIX', ''),
    ],

    // Upload limits (kilobytes) and the longest image edge kept after re-encoding.
    'upload_max_kb' => 3072,
    'image_max_px'  => 1600,
];
