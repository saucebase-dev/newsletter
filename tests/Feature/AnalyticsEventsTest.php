<?php

namespace Modules\Newsletter\Tests\Feature;

use Modules\Newsletter\Events\NewsletterSubscribed;
use Saucebase\Core\Facades\Capabilities;
use Tests\TestCase;

/** What Newsletter offers an analytics module to count. */
class AnalyticsEventsTest extends TestCase
{
    public function test_a_signup_counts_without_the_address(): void
    {
        $event = Capabilities::group('analytics')['newsletter_subscribed'];

        $this->assertSame(NewsletterSubscribed::class, $event['event']);
        $this->assertArrayNotHasKey('properties', $event);
    }
}
