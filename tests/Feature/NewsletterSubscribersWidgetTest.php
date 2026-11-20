<?php

namespace Modules\Newsletter\Tests\Feature;

use Brevo\Brevo;
use Brevo\Contacts\ContactsClient;
use Brevo\Contacts\Requests\GetListRequest;
use Brevo\Contacts\Types\GetListResponse;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Mockery;
use Modules\Newsletter\Drivers\ResendDriver;
use Modules\Newsletter\Filament\Widgets\NewsletterSubscribersWidget;
use ReflectionClass;
use RuntimeException;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Tests\TestCase;

class NewsletterSubscribersWidgetTest extends TestCase
{
    /** Pinned: the app's .env may pick another driver. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['newsletter.driver' => BrevoDriver::class, 'newsletter.driver_arguments.api_key' => 'key']);
    }

    private function stat(): Stat
    {
        $stats = (fn () => $this->getStats())->call(new NewsletterSubscribersWidget);

        return $stats[0];
    }

    /** Not set up yet: hidden rather than a dash on every dashboard load. */
    public function test_hidden_until_a_list_is_configured(): void
    {
        config(['newsletter.lists.subscribers.id' => null]);
        $this->assertFalse(NewsletterSubscribersWidget::canView());

        config(['newsletter.lists.subscribers.id' => 7]);
        $this->assertTrue(NewsletterSubscribersWidget::canView());
    }

    /** Without a key the count can never load: hidden, not a dash saying Brevo isn't configured. */
    public function test_hidden_without_an_api_key(): void
    {
        config(['newsletter.lists.subscribers.id' => 7, 'newsletter.driver_arguments.api_key' => null]);

        $this->assertFalse(NewsletterSubscribersWidget::canView());
    }

    /** The count reads Brevo's API directly; other drivers have no count. */
    public function test_hidden_for_drivers_other_than_brevo(): void
    {
        config([
            'newsletter.lists.subscribers.id' => 'seg_1',
            'newsletter.driver' => ResendDriver::class,
        ]);

        $this->assertFalse(NewsletterSubscribersWidget::canView());
    }

    /** Stats band (10–19): newsletter is 14. */
    public function test_its_place_on_the_dashboard(): void
    {
        $this->assertSame(14, NewsletterSubscribersWidget::getSort());
    }

    public function test_shows_the_brevo_list_size(): void
    {
        config(['newsletter.lists.subscribers.id' => '7']);

        $list = (new ReflectionClass(GetListResponse::class))->newInstanceWithoutConstructor();
        $list->totalSubscribers = 1234;

        $brevo = (new ReflectionClass(Brevo::class))->newInstanceWithoutConstructor();
        $brevo->contacts = new class($list) extends ContactsClient
        {
            public function __construct(private GetListResponse $list) {}

            public function getList(int $listId, GetListRequest $request = new GetListRequest, ?array $options = null): ?GetListResponse
            {
                return $listId === 7 ? $this->list : null;
            }
        };
        $this->app->instance('newsletter', Mockery::mock(BrevoDriver::class, ['getApi' => $brevo]));

        $this->assertSame('1,234', $this->stat()->getValue());
    }

    public function test_falls_back_to_a_dash_when_brevo_fails(): void
    {
        config(['newsletter.lists.subscribers.id' => '7']);
        $driver = Mockery::mock(BrevoDriver::class);
        $driver->shouldReceive('getApi')->andThrow(new RuntimeException('down'));
        $this->app->instance('newsletter', $driver);

        $this->assertSame('—', $this->stat()->getValue());
    }
}
