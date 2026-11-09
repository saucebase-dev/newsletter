# Newsletter Module

Collect double opt-in signups and sync them to your email provider's list, built on [`spatie/laravel-newsletter`](https://github.com/spatie/laravel-newsletter) with its Brevo driver, or the bundled Resend driver. Ships a subscribe form and status page for Vue and React, plus a Filament widget that shows the subscriber count (Brevo only).

It collects subscribers only: write and send your newsletters in the provider (Brevo).

This module is part of **[Saucebase](https://github.com/saucebase-dev/saucebase)**

## Setup

Pick a provider by name and give it a key and list:

```
NEWSLETTER_DRIVER=brevo          # brevo (default), resend, mailchimp, mailerlite, mailcoach, none
NEWSLETTER_API_KEY=your-api-key
NEWSLETTER_LIST_ID=your-list-id
NEWSLETTER_ENDPOINT=             # MailChimp and Mailcoach only, optional
NEWSLETTER_CONFIRMATION_EXPIRY_MINUTES=10080   # optional, default 7 days
```

`NEWSLETTER_LIST_ID` is the provider's own list:

| Driver | List ID | API key |
|---|---|---|
| `brevo` | numeric list ID (*Contacts → Lists*) | *SMTP & API → API Keys* |
| `resend` | segment ID (*Audience → Segments*) | *API Keys*, **Full access** |
| `mailchimp` | audience ID | needs `drewm/mailchimp-api` |
| `mailerlite` | group ID | needs `mailerlite/mailerlite-php` |
| `mailcoach` | list UUID | needs `spatie/mailcoach-sdk-php` |
| `none` | — | stores nothing (Spatie's `NullDriver`) |

`NEWSLETTER_DRIVER` also takes a class implementing `Spatie\Newsletter\Drivers\Driver`, for a custom driver: `NEWSLETTER_DRIVER='App\Newsletter\MyDriver'` (single quotes or none; double quotes break on the backslashes). A custom driver gets Brevo's field names.

The module replaces Spatie's `newsletter` config, so these are the only variables read.

Resend: contacts get `first_name` and `last_name`. Unsubscribing removes the contact from the segment and keeps the contact, like Brevo.

### Admin widget: Brevo only

The Filament subscriber-count widget reads Brevo's API directly, because Spatie's driver interface has no count method. With any other driver, Resend included, the widget is hidden.

## Admin settings

*Settings → Newsletter* (needs `manage settings`), no release needed:

| Setting | Default | Effect |
|---|---|---|
| Double opt-in | on | Off: a signup goes to the provider straight away, no confirmation email. Some countries require it on. |
| Skip confirmation for verified users | on | A signed-in user with a verified email, subscribing that email, is added straight away. Only while double opt-in is on. |

Driver, API key, list ID and link expiry stay in `.env`.

## Usage

Everyone, signed in or not, sees the signup above the footer on public pages. Place the form anywhere else too; the import is the same in Vue and React, since installing keeps only your stack's files:

```vue
<script setup lang="ts">
import { NewsletterForm } from '@modules/newsletter/resources/js';
</script>

<template><NewsletterForm /></template>
```

```tsx
import { NewsletterForm } from '@modules/newsletter/resources/js';
```

With double opt-in on, a signup sends a confirmation email and the address only reaches the provider after the visitor clicks the link. Each driver gets its own name fields, plus whatever stops the provider sending a second opt-in email.:

| Driver | Sent |
|---|---|
| Brevo (default) | `FIRSTNAME`, `LASTNAME` |
| Resend | `first_name`, `last_name` |
| MailChimp | `FNAME`, `LNAME` (driver sets `status: subscribed`) |
| MailerLite | `name`, `last_name`, option `status: active` |
| Mailcoach | `first_name`, `last_name`, `skip_confirmation` |

Brevo and Resend are tested against live accounts; the others follow their Spatie driver and still need a live check.

Call the API directly with the facade:

```php
use Spatie\Newsletter\Facades\Newsletter;

Newsletter::subscribeOrUpdate('user@example.com', ['FIRSTNAME' => 'Jane']);
Newsletter::isSubscribed('user@example.com');
```
