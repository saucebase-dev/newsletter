<?php

namespace Modules\Newsletter\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use Spatie\Newsletter\Facades\Newsletter;
use Tests\TestCase;

class NewsletterSubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_email_sends_confirmation_without_subscribing_yet(): void
    {
        Notification::fake();
        Newsletter::shouldReceive('subscribeOrUpdate')->never();

        $response = $this->from('/')->post(route('newsletter.subscribe'), [
            'email' => 'subscriber@example.com',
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
                && $notification->name === 'Jane Doe'
        );
    }

    public function test_invalid_email_fails_validation_without_sending_anything(): void
    {
        Notification::fake();

        $this->post(route('newsletter.subscribe'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_an_overlong_name_is_rejected(): void
    {
        Notification::fake();

        $this->post(route('newsletter.subscribe'), [
            'email' => 'subscriber@example.com',
            'name' => str_repeat('a', 101),
        ])->assertSessionHasErrors('name');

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
}
