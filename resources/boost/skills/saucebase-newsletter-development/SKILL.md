---
name: saucebase-newsletter-development
description: Work on the Newsletter module (modules/newsletter) — double opt-in signups, the signed confirmation link, the Brevo driver config, the status page, NewsletterForm, and the subscriber-count widget. Use when changing any of these or their tests.
---

# Newsletter Module

Paths are relative to `modules/newsletter/` unless they say otherwise. Commands run from the application root.

## Flow

1. `POST /newsletter/subscribe` validates `email` and `name` (`Http\Requests\SubscribeRequest`), then sends `NewsletterConfirmation` on demand and redirects back; `NewsletterForm` then swaps itself for a "Check your inbox" message with a "Use a different email" button. Nothing goes to Brevo yet.
2. The email links to `GET /newsletter/confirm`, a temporary signed URL carrying `email` and `name`.
3. `confirm()` checks the signature itself rather than using the `signed` middleware: a tampered link gets a 403, while an expired or already-used link renders `Status` with `state: expired` and a resend button (`POST` to the same URL).
4. On success it calls `Newsletter::subscribeOrUpdate($email, ['OPT_IN' => true, 'FIRSTNAME', 'LASTNAME'])`. A registered user's `name` beats the typed one (`Support\SubscriberName`).
5. Confirm and resend redirect to `GET /newsletter/status` with a flashed `newsletter_status`. A visit with no flash redirects to `/`.

A link works once. `confirm()` claims its signature with `Cache::add` (atomic, kept for
`confirmation_expiry_minutes`) before calling the provider, and releases it when the provider
fails, so a provider hiccup doesn't burn the link. `email` and `name` are read from the signed
query string only (`query()`, never `input()`): the signature doesn't cover a request body.

## Key Files

| Layer | Files |
|-------|-------|
| Provider | `NewsletterServiceProvider` (`replaceConfig` over Spatie's defaults) |
| Controller | `NewsletterController` |
| Mail | `Notifications/NewsletterConfirmation` |
| Filament | `NewsletterPlugin`, `Widgets/NewsletterSubscribersWidget` (Brevo `totalSubscribers`, cached 5 min; hidden until a list is configured, `—` when Brevo fails; sort 14, half width) |
| Pages | `resources/js/{vue,react}/pages/Status` |
| Components | `NewsletterForm`, exported by name from `resources/js/{vue,react}/index.ts`; `NewsletterSignup` wraps it for guests only and is registered in the `bottom` global slot by `app.ts` |

## Config

`NEWSLETTER_API_KEY` and `NEWSLETTER_LIST_ID` are required. `NEWSLETTER_DRIVER` defaults to Spatie's `BrevoDriver`, and `NEWSLETTER_CONFIRMATION_EXPIRY_MINUTES` defaults to 7 days.

## Testing

Fake Brevo at the facade (`Newsletter::shouldReceive(...)`). For the widget, bind a mocked `BrevoDriver` as `newsletter`. Module pages fail Inertia's file check, so assert with `component('Newsletter::Status', false)`.

```bash
php artisan test modules/newsletter/tests
```
