<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bootstrap account credentials (SaaSBootstrapSeeder)
    |--------------------------------------------------------------------------
    |
    | Passwords for the seeded bootstrap accounts come from the environment
    | only. There is intentionally NO production default: if a password env
    | var is missing in a non-local environment, the seeder fails loudly
    | instead of creating an account with a known password.
    |
    | Re-run semantics: an existing account's password is only changed when
    | its env var is explicitly set (that is how you rotate a password via
    | the seeder). With no env var set, re-running the seeder leaves existing
    | passwords untouched.
    |
    */

    'super_admin' => [
        'name'     => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email'    => env('SUPER_ADMIN_EMAIL', 'net3ilyas@gmail.com'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'client_admin' => [
        'name'     => env('CLIENT_ADMIN_NAME', 'Jalil Traders Admin'),
        'email'    => env('CLIENT_ADMIN_EMAIL', 'admin@jaliltraders.com'),
        'password' => env('CLIENT_ADMIN_PASSWORD'),
    ],

    'drivers' => [
        'azmat'  => ['password' => env('DRIVER_AZMAT_PASSWORD')],
        'shahid' => ['password' => env('DRIVER_SHAHID_PASSWORD')],
    ],

    /*
    |--------------------------------------------------------------------------
    | Initial portal security code
    |--------------------------------------------------------------------------
    |
    | Optional. When set, the seeder stores it (hashed) as the portal
    | pre-login security code — but only if no code is configured yet, so
    | re-running the seeder never silently rotates the live code. Change the
    | code afterwards from Super Admin settings.
    |
    */

    'portal_security_code' => env('PORTAL_SECURITY_CODE'),

];
