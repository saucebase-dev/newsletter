---
name: saucebase-newsletter-development
description: Work on the Newsletter module (modules/newsletter) — double opt-in signups, the signed confirmation link, the provider driver config (Brevo, Resend, …), the bundled Resend driver, the status page, NewsletterForm, and the subscriber-count widget. Use when changing any of these or their tests.
---

# Newsletter Module

Paths are relative to `modules/newsletter/` unless they say otherwise. Commands run from the application root.

## Flow

Settings (`Settings\NewsletterSettings`, page `Filament\Pages\NewsletterSettings`, sort 95): `double_opt_in`, `skip_for_verified_users`. With double opt-in off, or a verified user subscribing their own account email, `store()` subscribes straight away and redirects to `status`; otherwise the flow below runs.

1. `POST /newsletter/subscribe` validates `email` (`Http\Requests\SubscribeRequest`; the form asks for nothing else, and nothing a visitor types may reach the confirmation email, which anyone can send to a stranger), then sends `NewsletterConfirmation` on demand and redirects back; `NewsletterForm` toasts "Check your inbox" with the address and swaps itself for the same thank-you as a confirmed signup, with a "Use a different email" button: the page can't tell when they confirm from their mail app. Nothing goes to the provider yet.
2. The email links to `GET /newsletter/confirm`, a temporary signed URL carrying `email`.
3. `confirm()` checks the signature itself rather than using the `signed` middleware: a tampered link gets a 403, while an expired or already-used link renders `Status` with `state: expired` and a resend button (`POST` to the same URL).
4. On success it calls `Newsletter::subscribeOrUpdate($email, $properties, '', $options)`. `NewsletterController::attributes()` maps per driver class: name fields plus whatever stops the provider's own opt-in (MailerLite option `status: active`, Mailcoach `skip_confirmation`). A new driver needs a `match` arm there. The name fields come from the registered account with that address, if any (`Support\SubscriberName`); a guest has none. A refused signup returns `failed` and logs `Newsletter::getLastError()` with the driver, never the address.
5. Confirm and resend redirect to `GET /newsletter/status` with a flashed `newsletter_status`. A visit with no flash redirects to `/`.

A link works once. `confirm()` claims its signature with `Cache::add` (atomic, kept for
`confirmation_expiry_minutes`) before calling the provider, and releases it when the provider
fails, so a provider hiccup doesn't burn the link. `email` is read from the signed
query string only (`query()`, never `input()`): the signature doesn't cover a request body.

## Key Files

| Layer | Files |
|-------|-------|
| Provider | `NewsletterServiceProvider` (`replaceConfig` over Spatie's defaults) |
| Controller | `NewsletterController` |
| Drivers | All Spatie's, Resend included since 5.6 (list = segment ID; its updates keep a global opt-out, so `NewsletterController::liftOptOut()` lifts it, for a proven address only). |
| Events | `NewsletterSubscribed` (`$email`), when the provider accepts a signup. `routes/capabilities.php` declares what an analytics module may count |
| Mail | `Notifications/NewsletterConfirmation` |
| Filament | `NewsletterPlugin`, `Widgets/NewsletterSubscribersWidget` (Brevo only, hidden for any other driver; `totalSubscribers`, cached 5 min; hidden until an API key and a list are configured, `—` when Brevo fails; sort 14, half width) |
| Pages | `resources/js/{vue,react}/pages/Status` (writes the outcome to `lib/subscription`) |
| Browser memory | `resources/js/lib/subscription.ts` (`remember`/`recall`/`forget`, localStorage key `newsletter`): the form shows "Check your inbox" or "You're subscribed" after a reload. A hint only, never checked against the provider. Vitest: `npx vitest run modules/newsletter` |
| Components | `NewsletterForm`, exported by name from `resources/js/{vue,react}/index.ts`; `NewsletterForm` emits `change` (React `onChange`) with its shown state; `NewsletterSignup` follows it to swap the heading ("Thanks for subscribing" once signed up, pending or confirmed) and hide the privacy line. Once signed up, the state icon leads: the form's `heading` slot (React prop) renders under the icon, and `NewsletterSignup` moves its title there. `NewsletterSignup` wraps it for everyone (signed-in users too: an account doesn't mean a subscription) and is registered in the `site::content.after` global slot by `app.ts` through `NewsletterSignupSlot`, which reads the page and hides it until a provider is set |

## Config

`NEWSLETTER_DRIVER` is a name (`brevo`, `resend`, `mailchimp`, `mailerlite`, `mailcoach`, `none`) that `config/config.php` maps to the class Spatie reads from `newsletter.driver`; a `Driver` class name also works; anything else throws at config load. There is no default: unset, `newsletter.default` is null, Spatie boots on the null driver, the provider shares `newsletter.enabled = false` (so `NewsletterSignupSlot` renders nothing), and `store()`/`confirm()` return `failed` and log that `NEWSLETTER_DRIVER` is not set. A guessed provider once got another provider's key and failed every signup. `NEWSLETTER_API_KEY`, `NEWSLETTER_LIST_ID` (provider's list: Resend segment, MailerLite group, …), optional `NEWSLETTER_ENDPOINT` and `NEWSLETTER_CONFIRMATION_EXPIRY_MINUTES` (7 days). The provider replaces Spatie's config (`replaceConfig`): both merge into `newsletter` and load order would decide the winner.

## Testing

Tests that expect Brevo fields pin `config(['newsletter.driver' => BrevoDriver::class, 'newsletter.default' => 'brevo'])` in `setUp`, because the app's `.env` may pick another driver or none. E2E needs `NEWSLETTER_DRIVER=none` in `.env.e2e` (CI sets it in `test.yml`), or the section is hidden. Settings need `RefreshDatabase`; change them with `app(NewsletterSettings::class)->fill([...])->save()`. Fake the provider at the facade (`Newsletter::shouldReceive(...)`). For the widget, bind a mocked `BrevoDriver` as `newsletter`. Module pages fail Inertia's file check, so assert with `component('Newsletter::Status', false)`.

```bash
php artisan test modules/newsletter/tests
```
