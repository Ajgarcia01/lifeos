<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    |
    | Life OS is a personal application. Set REGISTRATION_ENABLED=false once
    | your own account exists to close public sign-up (see config/fortify.php).
    |
    */

    'registration_enabled' => (bool) env('REGISTRATION_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Today alert windows (days)
    |--------------------------------------------------------------------------
    |
    | Alerts are derived from source data on every request. These windows
    | control how far ahead each kind of reminder starts showing up.
    |
    */

    'alerts' => [
        'document_days' => 30,
        'birthday_days' => 14,
        'trip_days' => 14,
        'goal_days' => 30,
    ],

    'upcoming' => [
        'days' => 14,
        'limit' => 5,
    ],

];
