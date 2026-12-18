<?php

use Modules\Newsletter\Drivers\ResendDriver;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Spatie\Newsletter\Drivers\Driver;
use Spatie\Newsletter\Drivers\MailChimpDriver;
use Spatie\Newsletter\Drivers\MailcoachDriver;
use Spatie\Newsletter\Drivers\MailerLiteDriver;
use Spatie\Newsletter\Drivers\NullDriver;

/*
|--------------------------------------------------------------------------
| Newsletter Driver
|--------------------------------------------------------------------------
|
| Pick a provider by name with NEWSLETTER_DRIVER, like a cache store or
| mailer. There is no default: a guessed provider gets another one's key
| and fails every signup. Until it is set the signup section is hidden
| and signups are refused. NEWSLETTER_LIST_ID is that provider's list: Brevo list, Resend
| segment, MailChimp audience, MailerLite group or Mailcoach list UUID.
| MailChimp, MailerLite and Mailcoach need their SDK installed. A Driver
| class name works too (single quotes or none in .env).
|
*/
$drivers = [
    'brevo' => BrevoDriver::class,
    'resend' => ResendDriver::class,
    'mailchimp' => MailChimpDriver::class,
    'mailerlite' => MailerLiteDriver::class,
    'mailcoach' => MailcoachDriver::class,
    // Not `null`: env() turns that string into null.
    'none' => NullDriver::class,
];

$default = env('NEWSLETTER_DRIVER') ?: null;

return [
    'name' => 'Newsletter',

    'default' => $default,

    // Spatie reads the class from here; unset boots on the null driver.
    // A class implementing Spatie's Driver works too, for custom drivers.
    'driver' => $default === null ? NullDriver::class : $drivers[$default] ?? (is_a($default, Driver::class, true) ? $default : throw new InvalidArgumentException(
        "Unknown NEWSLETTER_DRIVER `{$default}`. Use one of: ".implode(', ', array_keys($drivers)).', or a Driver class.'
    )),

    'driver_arguments' => [
        'api_key' => env('NEWSLETTER_API_KEY'),
        'endpoint' => env('NEWSLETTER_ENDPOINT'),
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
