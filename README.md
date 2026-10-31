# Newsletter Module

Collect double opt-in signups and sync them to your email provider's list, built on [`spatie/laravel-newsletter`](https://github.com/spatie/laravel-newsletter) with its Brevo driver. Ships a subscribe form and status page for Vue and React, plus a Filament widget that shows the subscriber count.

It collects subscribers only: write and send your newsletters in the provider (Brevo).

This module is part of **[Saucebase](https://github.com/saucebase-dev/saucebase)**

## Setup

1. Get a Brevo API key (*SMTP & API → API Keys*) and the numeric ID of a list (*Contacts → Lists*).
2. Add both to `.env`:

   ```
   NEWSLETTER_API_KEY=your-brevo-api-key
   NEWSLETTER_LIST_ID=123
   ```

3. Optional: `NEWSLETTER_CONFIRMATION_EXPIRY_MINUTES` (default 7 days). `NEWSLETTER_DRIVER` takes any `Spatie\Newsletter\Drivers\Driver`. The admin widget only works with Brevo.

## Usage

Guests see the signup above the footer on public pages. Place the form anywhere else too; the import is the same in Vue and React, since installing keeps only your stack's files:

```vue
<script setup lang="ts">
import { NewsletterForm } from '@modules/newsletter/resources/js';
</script>

<template><NewsletterForm /></template>
```

```tsx
import { NewsletterForm } from '@modules/newsletter/resources/js';
```

A signup sends a confirmation email. The address only reaches Brevo after the visitor clicks the link, and Brevo receives `OPT_IN`, `FIRSTNAME` and `LASTNAME`.

Call the API directly with the facade:

```php
use Spatie\Newsletter\Facades\Newsletter;

Newsletter::subscribeOrUpdate('user@example.com', ['FIRSTNAME' => 'Jane']);
Newsletter::isSubscribed('user@example.com');
```
