<?php

namespace Modules\Newsletter\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Modules\Newsletter\Drivers\ResendDriver;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Spatie\Newsletter\Drivers\MailChimpDriver;
use Spatie\Newsletter\Drivers\MailcoachDriver;
use Spatie\Newsletter\Drivers\MailerLiteDriver;
use Spatie\Newsletter\Drivers\NullDriver;
use Spatie\Newsletter\Facades\Newsletter;
use Tests\TestCase;

class NewsletterConfirmationTest extends TestCase
{
    use RefreshDatabase;

    /** Pinned: the app's .env may pick another driver. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['newsletter.driver' => BrevoDriver::class]);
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
            'no name' => [[], []],
            'full name' => [['name' => 'Jane Doe'], ['FIRSTNAME' => 'Jane', 'LASTNAME' => 'Doe']],
            'one-word name leaves LASTNAME empty' => [['name' => 'Prince'], ['FIRSTNAME' => 'Prince', 'LASTNAME' => '']],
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

        // After mocking: the mock resolves the configured driver once, and the
        // MailChimp, MailerLite and Mailcoach SDKs aren't installed.
        config(['newsletter.driver' => $driver]);

        $this->get($this->confirmationUrl('subscriber@example.com', ['name' => 'Jane Doe']))
            ->assertRedirect(route('newsletter.status'));
    }

    public function test_a_registered_users_name_beats_the_one_typed_into_the_form(): void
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
     * Anyone can sign any address up, so the typed name lands in a stranger's inbox,
     * sent from the app's own domain. It must stay plain text, never a link.
     */
    public function test_a_typed_name_cannot_put_a_link_into_the_email(): void
    {
        $html = (string) (new NewsletterConfirmation('ada@example.com', '[Verify-your-account](https://evil.example)'))
            ->toMail(Notification::route('mail', 'ada@example.com'))
            ->render();

        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringContainsString('Verify-your-account', $html);
    }

    public function test_failed_sync_reports_the_failed_state(): void
    {
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);

        $this->get($this->confirmationUrl('subscriber@example.com'))
            ->assertSessionHas('newsletter_status.state', 'failed');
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
                && $notification->name === 'Jane Doe'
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
}
