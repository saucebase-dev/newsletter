<?php

use Spatie\Newsletter\Drivers\BrevoDriver;

return [
    'name' => 'Newsletter',

    /*
    |--------------------------------------------------------------------------
    | Newsletter Driver
    |--------------------------------------------------------------------------
    |
    | Any Spatie\Newsletter\Drivers\Driver implementation. Brevo ships with
    | spatie/laravel-newsletter since 5.5.
    |
    */
    'driver' => env('NEWSLETTER_DRIVER', BrevoDriver::class),

    'driver_arguments' => [
        'api_key' => env('NEWSLETTER_API_KEY'),
    ],

    'default_list_name' => 'subscribers',

    'lists' => [
        'subscribers' => [
            'id' => env('NEWSLETTER_LIST_ID'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Double Opt-In Confirmation Expiry
    |--------------------------------------------------------------------------
    |
    | Minutes a confirmation link stays valid. Also the TTL of the replay
    | guard, which only needs to outlive the link it guards.
    |
    */
    'confirmation_expiry_minutes' => (int) env('NEWSLETTER_CONFIRMATION_EXPIRY_MINUTES', 7 * 24 * 60),
];
