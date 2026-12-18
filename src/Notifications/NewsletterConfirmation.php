<?php

namespace Modules\Newsletter\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Newsletter\Support\SubscriberName;
use Saucebase\Core\Support\Markdown;

/**
 * Double opt-in confirmation. The address travels in the signed payload, so
 * tampering with it breaks the signature. Nothing a visitor typed is in the
 * email: anyone can sign a stranger's address up.
 */
class NewsletterConfirmation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $email) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addMinutes(config('newsletter.confirmation_expiry_minutes')),
            ['email' => $this->email],
        );

        $firstName = SubscriberName::for($this->email)[0] ?? null;

        return (new MailMessage)
            ->subject(__('Confirm your subscription'))
            ->greeting($firstName ? __('Hello :name!', ['name' => Markdown::escape($firstName)]) : __('Hello!'))
            ->line(__("You've asked to receive emails from us. Please confirm your email address."))
            ->action(__('Confirm Email'), $url)
            ->line(__('If you did not request this, you can safely ignore this email.'));
    }
}
