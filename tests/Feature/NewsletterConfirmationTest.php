<?php

namespace Modules\Newsletter\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Mockery;
use Mockery\MockInterface;
use Modules\Newsletter\Events\NewsletterSubscribed;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use Modules\Newsletter\Settings\NewsletterSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use Resend\Client;
use Resend\Contracts\Transporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use Resend\ValueObjects\Transporter\Payload;
use RuntimeException;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Spatie\Newsletter\Drivers\Driver;
use Spatie\Newsletter\Drivers\MailChimpDriver;
use Spatie\Newsletter\Drivers\MailcoachDriver;
use Spatie\Newsletter\Drivers\MailerLiteDriver;
use Spatie\Newsletter\Drivers\NullDriver;
use Spatie\Newsletter\Drivers\ResendDriver;
use Spatie\Newsletter\Facades\Newsletter;
use stdClass;
use Tests\TestCase;

class NewsletterConfirmationTest extends TestCase
{
    use RefreshDatabase;

    /** Pinned: the app's .env may pick another driver. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['newsletter.driver' => BrevoDriver::class, 'newsletter.default' => 'brevo']);
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function confirmationUrl(string $email, array $extra = [], $expiresAt = null): string
    {
        return URL::temporarySignedRoute(
            'newsletter.confirm',
            $expiresAt ?? now()->addMinutes(config('newsletter.confirmation_expiry_minutes')),
            ['email' => $email, ...$extra]
        );
    }

    private function resendViaHttp(string $url): TestResponse
    {
        return $this->withoutMiddleware(PreventRequestForgery::class)->post($url);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: array<string, string|bool>}>
     */
    public static function attributeProvider(): array
    {
        return [
            'a stranger has no name' => [[], []],
            // Links sent before the name field was removed still carry one, signed.
            'a name on an old link is ignored' => [['name' => 'Jane Doe'], []],
        ];
    }

    /**
     * @param  array<string, string>  $extra
     * @param  array<string, string|bool>  $expected
     */
    #[DataProvider('attributeProvider')]
    public function test_confirming_subscribes_with_the_right_attributes(array $extra, array $expected): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('subscriber@example.com', $expected, '', [])
            ->andReturn(['email' => 'subscriber@example.com']);

        $this->get($this->confirmationUrl('subscriber@example.com', $extra))
            ->assertRedirect(route('newsletter.status'))
            ->assertSessionHas('newsletter_status', ['state' => 'confirmed', 'email' => 'subscriber@example.com']);
    }

    /**
     * Each provider names the fields its own way, and every one must hear the
     * contact is already confirmed, or it sends its own opt-in email.
     *
     * @return array<string, array{0: class-string, 1: array<string, mixed>, 2: array<string, mixed>}>
     */
    public static function driverProvider(): array
    {
        return [
            'brevo' => [BrevoDriver::class, ['FIRSTNAME' => 'Jane', 'LASTNAME' => 'Doe'], []],
            'resend' => [ResendDriver::class, ['first_name' => 'Jane', 'last_name' => 'Doe'], []],
            'mailchimp' => [MailChimpDriver::class, ['FNAME' => 'Jane', 'LNAME' => 'Doe'], []],
            'mailerlite: status is an option, not a field' => [MailerLiteDriver::class, ['name' => 'Jane', 'last_name' => 'Doe'], ['status' => 'active']],
            'mailcoach' => [MailcoachDriver::class, ['first_name' => 'Jane', 'last_name' => 'Doe', 'skip_confirmation' => true], []],
            'null' => [NullDriver::class, [], []],
        ];
    }

    /**
     * @param  class-string  $driver
     * @param  array<string, mixed>  $properties
     * @param  array<string, mixed>  $options
     */
    #[DataProvider('driverProvider')]
    public function test_confirming_sends_each_drivers_own_fields(string $driver, array $properties, array $options): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('subscriber@example.com', $properties, '', $options)
            ->andReturn(['email' => 'subscriber@example.com']);

        // The only name there is: the registered account's.
        User::factory()->create(['email' => 'subscriber@example.com', 'name' => 'Jane Doe']);

        // After mocking: the mock resolves the configured driver once, and the
        // MailChimp, MailerLite and Mailcoach SDKs aren't installed.
        config(['newsletter.driver' => $driver]);

        $this->get($this->confirmationUrl('subscriber@example.com'))
            ->assertRedirect(route('newsletter.status'));
    }

    public function test_a_registered_users_name_beats_one_on_an_old_link(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com', 'name' => 'Jane Doe']);

        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with($user->email, ['FIRSTNAME' => 'Jane', 'LASTNAME' => 'Doe'], '', [])
            ->andReturn(['email' => $user->email]);

        $this->get($this->confirmationUrl($user->email, ['name' => 'Someone Else']))
            ->assertRedirect(route('newsletter.status'));
    }

    /**
     * Anyone can sign any address up, so nothing a visitor types may reach the email:
     * it lands in a stranger's inbox, sent from the app's own domain.
     */
    public function test_the_email_greets_only_registered_accounts_by_name(): void
    {
        User::factory()->create(['email' => 'member@example.com', 'name' => 'Jane Doe']);

        $render = fn (string $email): string => (string) (new NewsletterConfirmation($email))
            ->toMail(Notification::route('mail', $email))
            ->render();

        $this->assertStringContainsString('Hello Jane!', $render('member@example.com'));
        $this->assertStringContainsString('Hello!', $render('ada@example.com'));
    }

    public function test_one_word_account_name_leaves_the_last_name_empty(): void
    {
        User::factory()->create(['email' => 'member@example.com', 'name' => 'Prince']);

        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('member@example.com', ['FIRSTNAME' => 'Prince', 'LASTNAME' => ''], '', [])
            ->andReturn(['email' => 'member@example.com']);

        $this->get($this->confirmationUrl('member@example.com'))->assertRedirect(route('newsletter.status'));
    }

    public function test_failed_sync_reports_the_failed_state(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);
        Newsletter::shouldReceive('getLastError')->andReturn('boom');

        $this->get($this->confirmationUrl('subscriber@example.com'))
            ->assertSessionHas('newsletter_status.state', 'failed');
    }

    /** The visitor only sees "Something went wrong": the provider's reason must reach the log. */
    public function test_failed_sync_logs_the_providers_error(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);
        Newsletter::shouldReceive('getLastError')->once()->andReturn('Key not found');
        Log::spy();

        $this->get($this->confirmationUrl('subscriber@example.com'));

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => $context['error'] === 'Key not found'
                && $context['driver'] === BrevoDriver::class
                // The address is personal data: it stays out of the log.
                && ! str_contains(json_encode($context), 'subscriber@example.com')
        );
    }

    /** A link sent before the driver was unset must not reach the null driver and report success. */
    public function test_without_a_driver_a_confirmation_fails(): void
    {
        config(['newsletter.default' => null]);
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $this->get($this->confirmationUrl('subscriber@example.com'))
            ->assertSessionHas('newsletter_status.state', 'failed');
    }

    /** A transport error quotes the request URL, which holds the address, plain or URL-encoded. */
    public function test_the_logged_error_never_holds_the_address(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);
        Newsletter::shouldReceive('getLastError')->once()
            ->andReturn('cURL error 28 for https://api.resend.com/contacts/sub%2Bnews%40example.com (sub+news@example.com)');
        Log::spy();

        $this->get($this->confirmationUrl('sub+news@example.com'));

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => $context['error'] === 'cURL error 28 for https://api.resend.com/contacts/[email] ([email])'
        );
    }

    /**
     * Resend keeps an opt-out from all emails when a contact is updated, so a signup
     * would end on "confirmed" and get nothing.
     */
    private function optedOutOfResend(): MockInterface
    {
        // Before mocking: the mock takes the configured driver's class.
        config(['newsletter.driver' => ResendDriver::class, 'newsletter.driver_arguments.api_key' => 're_test']);
        $connection = Mockery::mock(Transporter::class);

        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(['id' => 'c_1', 'unsubscribed' => true]);
        Newsletter::shouldReceive('getApi')->andReturn(new Client($connection));

        return $connection;
    }

    private function liftsOptOut(Payload $payload): bool
    {
        $request = $payload->toRequest(BaseUri::from('api.resend.com'), Headers::withAuthorization(ApiKey::from('re_test')));

        return $request->getMethod() === 'PATCH'
            && $request->getUri()->getPath() === '/contacts/c_1'
            && (string) $request->getBody() === '{"unsubscribed":false}';
    }

    public function test_confirming_lifts_an_opt_out_from_resend(): void
    {
        $this->optedOutOfResend()->shouldReceive('request')->once()->withArgs($this->liftsOptOut(...))->andReturn(['object' => 'contact', 'id' => 'c_1']);

        $this->get($this->confirmationUrl('sub+news@example.com'))
            ->assertSessionHas('newsletter_status.state', 'confirmed');
    }

    public function test_an_opt_out_that_cannot_be_lifted_fails_and_leaves_the_link_usable(): void
    {
        $this->optedOutOfResend()->shouldReceive('request')->once()->andThrow(new RuntimeException('Timeout for subscriber@example.com'));
        Log::spy();

        $url = $this->confirmationUrl('subscriber@example.com');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->get($url)->assertSessionHas('newsletter_status.state', 'failed');

        $this->assertFalse(Cache::has('newsletter-confirm-used:'.$query['signature']));
        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $_message, array $context): bool => $context['error'] === 'Timeout for [email]'
        );
    }

    /** Without the email step anyone can type anyone's address: their opt-out must hold. */
    public function test_an_unproven_address_keeps_its_opt_out(): void
    {
        app(NewsletterSettings::class)->fill(['double_opt_in' => false])->save();
        $this->optedOutOfResend()->shouldReceive('request')->never();

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com'])
            ->assertRedirect(route('newsletter.status'));
    }

    public function test_a_verified_user_lifts_their_own_opt_out(): void
    {
        app(NewsletterSettings::class)->fill(['double_opt_in' => true, 'skip_for_verified_users' => true])->save();
        $user = User::factory()->create(['email' => 'member@example.com']);
        $this->optedOutOfResend()->shouldReceive('request')->once()->withArgs($this->liftsOptOut(...))->andReturn(['object' => 'contact', 'id' => 'c_1']);

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->actingAs($user)
            ->post(route('newsletter.subscribe'), ['email' => 'member@example.com'])
            ->assertSessionHas('newsletter_status.state', 'confirmed');
    }

    /** Mailcoach answers with a subscriber object, not an array. */
    public function test_confirming_works_when_the_provider_answers_with_an_object(): void
    {
        config(['newsletter.driver' => MailcoachDriver::class]);
        // The interface, not the driver: Mailcoach's SDK is optional and not installed here.
        $driver = Mockery::mock(Driver::class);
        $driver->shouldReceive('subscribeOrUpdate')->once()->andReturn(new stdClass);
        Newsletter::swap($driver);

        $this->get($this->confirmationUrl('subscriber@example.com'))
            ->assertSessionHas('newsletter_status.state', 'confirmed');
    }

    public function test_tampered_email_is_rejected(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $url = str_replace('subscriber%40example.com', 'attacker%40example.com', $this->confirmationUrl('subscriber@example.com'));

        $this->get($url)->assertForbidden();
    }

    public function test_expired_link_shows_recovery_screen_without_syncing(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $this->get($this->confirmationUrl('subscriber@example.com', [], now()->subDay()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Newsletter::Status', false)->where('state', 'expired'));
    }

    public function test_a_link_works_only_once(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(['email' => 'subscriber@example.com']);

        $url = $this->confirmationUrl('subscriber@example.com');

        $this->get($url)->assertRedirect(route('newsletter.status'));
        $this->get($url)->assertOk();
    }

    /**
     * The signature covers the query string only. An address in the request body
     * must not ride on a link signed for another one.
     */
    public function test_confirming_reads_the_address_from_the_signed_link_only(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('subscriber@example.com', [], '', [])
            ->andReturn(['email' => 'subscriber@example.com']);

        $this->json('GET', $this->confirmationUrl('subscriber@example.com'), ['email' => 'attacker@example.com'])
            ->assertRedirect(route('newsletter.status'));
    }

    public function test_resending_reads_the_address_from_the_signed_link_only(): void
    {
        Notification::fake();

        $url = $this->confirmationUrl('subscriber@example.com', [], now()->subDay());

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->postJson($url, ['email' => 'attacker@example.com'])
            ->assertRedirect(route('newsletter.status'));

        Notification::assertSentOnDemand(
            NewsletterConfirmation::class,
            fn (NewsletterConfirmation $_n, array $_c, object $notifiable): bool => $notifiable->routes['mail'] === 'subscriber@example.com'
        );
        Notification::assertSentOnDemandTimes(NewsletterConfirmation::class, 1);
    }

    /**
     * Claimed before the provider is called, in one step: two clicks at once must not
     * both reach the provider.
     */
    public function test_a_link_is_claimed_before_the_provider_is_called(): void
    {
        $url = $this->confirmationUrl('subscriber@example.com');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturnUsing(function () use ($query): array {
            $this->assertTrue(Cache::has('newsletter-confirm-used:'.$query['signature']));

            return ['email' => 'subscriber@example.com'];
        });

        $this->get($url)->assertRedirect(route('newsletter.status'));
    }

    /** A provider hiccup must not burn the link: the same link tries again. */
    public function test_a_failed_sync_leaves_the_link_usable(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->twice()->andReturn(false, ['email' => 'subscriber@example.com']);
        Newsletter::shouldReceive('getLastError')->andReturn('boom');

        $url = $this->confirmationUrl('subscriber@example.com');

        $this->get($url)->assertSessionHas('newsletter_status.state', 'failed');
        $this->get($url)->assertSessionHas('newsletter_status.state', 'confirmed');
    }

    public function test_resend_on_expired_link_sends_new_confirmation_email(): void
    {
        Notification::fake();

        $url = $this->confirmationUrl('subscriber@example.com', ['name' => 'Jane Doe'], now()->subDay());

        $this->resendViaHttp($url)->assertRedirect(route('newsletter.status'));

        Notification::assertSentOnDemand(
            NewsletterConfirmation::class,
            fn (NewsletterConfirmation $notification, array $_channels, object $notifiable): bool => $notifiable->routes['mail'] === 'subscriber@example.com'
                // The new link drops the name an old one carried.
                && ! str_contains(urldecode($notification->toMail($notifiable)->actionUrl), 'Jane')
        );
    }

    public function test_resend_with_tampered_signature_is_rejected(): void
    {
        Notification::fake();

        $url = str_replace('subscriber%40example.com', 'attacker%40example.com', $this->confirmationUrl('subscriber@example.com', [], now()->subDay()));

        $this->resendViaHttp($url)->assertForbidden();
        Notification::assertNothingSent();
    }

    public function test_the_email_carries_a_signed_confirmation_link(): void
    {
        Notification::fake();

        $this->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com']);

        Notification::assertSentOnDemand(NewsletterConfirmation::class, function (NewsletterConfirmation $notification, array $_c, object $notifiable): bool {
            $url = $notification->toMail($notifiable)->actionUrl;

            return str_contains($url, '/newsletter/confirm') && str_contains($url, 'signature=');
        });
    }

    public function test_a_confirmed_signup_is_announced_once(): void
    {
        Event::fake([NewsletterSubscribed::class]);
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(['email' => 'subscriber@example.com']);
        $url = $this->confirmationUrl('subscriber@example.com');

        $this->get($url);
        $this->get($url);

        Event::assertDispatchedTimes(NewsletterSubscribed::class, 1);
        Event::assertDispatched(fn (NewsletterSubscribed $event): bool => $event->email === 'subscriber@example.com');
    }

    public function test_a_signup_the_provider_refused_is_not_announced(): void
    {
        Event::fake([NewsletterSubscribed::class]);
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);
        Newsletter::shouldReceive('getLastError')->andReturn('refused');

        $this->get($this->confirmationUrl('subscriber@example.com'));

        Event::assertNotDispatched(NewsletterSubscribed::class);
    }
}
