<?php

namespace Modules\Newsletter\Settings;

use Spatie\LaravelSettings\Settings;

class NewsletterSettings extends Settings
{
    /** Off: a signup goes to the provider straight away, no confirmation email. */
    public bool $double_opt_in;

    /** A signed-in user with a verified email, subscribing that email, needs no confirmation. */
    public bool $skip_for_verified_users;

    public static function group(): string
    {
        return 'newsletter';
    }
}
