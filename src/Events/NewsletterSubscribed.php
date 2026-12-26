<?php

namespace Modules\Newsletter\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** The email provider accepted a signup, after the confirmation when double opt-in is on. */
class NewsletterSubscribed
{
    use Dispatchable;

    public function __construct(
        public string $email,
    ) {}
}
