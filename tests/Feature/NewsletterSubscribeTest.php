<?php

namespace Modules\Newsletter\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Newsletter\Events\NewsletterSubscribed;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use Modules\Newsletter\Settings\NewsletterSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Spatie\Newsletter\Facades\Newsletter;
use Tests\TestCase;

class NewsletterSubscribeTest extends TestCase
{
    use RefreshDatabase;

    /** Pinned: the app's .env may pick another driver. */
    protected function setUp(): void
    {
        parent::setUp();

        config(['newsletter.driver' => BrevoDriver::class, 'newsletter.default' => 'brevo']);
    }

    public function test_valid_email_sends_confirmation_without_subscribing_yet(): void
    {
        Notification::fake();
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $response = $this->from('/')->post(route('newsletter.subscribe'), [
            'email' => 'subscriber@example.com',
            // No longer a field: a direct POST with one must not get it into the email.
            'name' => 'Jane Doe',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasNoErrors();
        // The form shows "check your inbox" itself, so nothing is flashed.
        $response->assertSessionMissing('toast');

        Notification::assertSentOnDemand(
            NewsletterConfirmation::class,
            fn (NewsletterConfirmation $notification, array $_channels, object $notifiable): bool => $notifiable->routes['mail'] === 'subscriber@example.com'
                && $notification->email === 'subscriber@example.com'
                && ! str_contains(urldecode($notification->toMail($notifiable)->actionUrl), 'Jane')
        );
    }

    /** No email goes out for a link that could never work, and the log says what to set. */
    public function test_without_a_driver_a_signup_is_refused_and_logged(): void
    {
        config(['newsletter.default' => null]);
        Notification::fake();
        Newsletter::shouldReceive('subscribeOrUpdate')->never();
        Log::spy();

        $this->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com'])
            ->assertSessionHas('newsletter_status.state', 'failed');

        Notification::assertNothingSent();
        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message): bool => str_contains($message, 'NEWSLETTER_DRIVER')
        );
    }

    /** The signup section reads this: hidden until a provider is set. */
    public function test_pages_are_told_whether_a_driver_is_set(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('newsletter.enabled', true));

        config(['newsletter.default' => null]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('newsletter.enabled', false));
    }

    private function settings(array $values): void
    {
        app(NewsletterSettings::class)->fill($values)->save();
    }

    public function test_with_double_opt_in_off_it_subscribes_straight_away(): void
    {
        Notification::fake();
        $this->settings(['double_opt_in' => false]);

        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('subscriber@example.com', [], '', [])
            ->andReturn(['email' => 'subscriber@example.com']);

        $this->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com', 'name' => 'Jane Doe'])
            ->assertRedirect(route('newsletter.status'))
            ->assertSessionHas('newsletter_status', ['state' => 'confirmed', 'email' => 'subscriber@example.com']);

        Notification::assertNothingSent();
    }

    public function test_a_direct_subscribe_reports_a_provider_failure(): void
    {
        $this->settings(['double_opt_in' => false]);
        Newsletter::shouldReceive('subscribeOrUpdate')->once()->andReturn(false);
        Newsletter::shouldReceive('getLastError')->andReturn('boom');

        $this->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com'])
            ->assertSessionHas('newsletter_status', ['state' => 'failed', 'email' => 'subscriber@example.com']);
    }

    /** Their account already proved the address. */
    public function test_a_verified_user_subscribing_their_own_email_skips_the_confirmation(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'member@example.com', 'name' => 'Jane Doe']);

        Newsletter::shouldReceive('subscribeOrUpdate')
            ->once()
            ->with('member@example.com', ['FIRSTNAME' => 'Jane', 'LASTNAME' => 'Doe'], '', [])
            ->andReturn(['email' => 'member@example.com']);

        $this->actingAs($user)->post(route('newsletter.subscribe'), ['email' => 'Member@Example.com'])
            ->assertSessionHas('newsletter_status', ['state' => 'confirmed', 'email' => 'member@example.com']);

        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{0: \Closure(): array<string, mixed>}>
     */
    public static function stillConfirmsProvider(): array
    {
        return [
            'someone else\'s address' => [fn () => ['user' => ['email_verified_at' => now()], 'email' => 'stranger@example.com']],
            'unverified account' => [fn () => ['user' => ['email_verified_at' => null], 'email' => 'member@example.com']],
            'skip turned off' => [fn () => ['user' => ['email_verified_at' => now()], 'email' => 'member@example.com', 'settings' => ['skip_for_verified_users' => false]]],
        ];
    }

    #[DataProvider('stillConfirmsProvider')]
    public function test_a_signed_in_user_still_gets_a_confirmation_when(\Closure $case): void
    {
        $case = $case();
        Notification::fake();
        $this->settings($case['settings'] ?? []);
        $user = User::factory()->create(['email' => 'member@example.com', ...$case['user']]);
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $this->actingAs($user)->from('/')->post(route('newsletter.subscribe'), ['email' => $case['email']])
            ->assertRedirect('/');

        Notification::assertSentOnDemandTimes(NewsletterConfirmation::class, 1);
    }

    public function test_invalid_email_fails_validation_without_sending_anything(): void
    {
        Notification::fake();

        $this->post(route('newsletter.subscribe'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_the_status_page_renders_the_flashed_payload(): void
    {
        $this->withSession(['newsletter_status' => ['state' => 'pending', 'email' => 'a@example.com']])
            ->get(route('newsletter.status'))
            ->assertInertia(fn ($page) => $page
                ->component('Newsletter::Status', false)
                ->where('state', 'pending')
                ->where('email', 'a@example.com'));
    }

    public function test_the_status_page_bounces_home_without_a_flashed_payload(): void
    {
        $this->get(route('newsletter.status'))->assertRedirect('/');
    }

    /** Typing an address is not a signup yet. */
    public function test_asking_for_a_confirmation_is_not_announced_as_a_signup(): void
    {
        Event::fake([NewsletterSubscribed::class]);
        Notification::fake();

        $this->post(route('newsletter.subscribe'), ['email' => 'subscriber@example.com']);

        Event::assertNotDispatched(NewsletterSubscribed::class);
    }
}
