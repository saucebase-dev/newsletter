<?php

use Modules\Newsletter\Events\NewsletterSubscribed;
use Saucebase\Core\Facades\Capabilities;

// What an analytics module may count, if one is installed. Never the address.
Capabilities::add('analytics', [
    'newsletter_subscribed' => ['event' => NewsletterSubscribed::class],
]);
