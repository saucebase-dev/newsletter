# Saucebase Newsletter

<div align="center">

[![Tests](https://github.com/saucebase-dev/newsletter/actions/workflows/test.yml/badge.svg)](https://github.com/saucebase-dev/newsletter/actions/workflows/test.yml)
[![Release](https://img.shields.io/github/v/release/saucebase-dev/newsletter)](https://github.com/saucebase-dev/newsletter/releases)
[![Saucebase Core](https://img.shields.io/packagist/dependency-v/saucebase/newsletter/saucebase%2Fcore?label=Saucebase%20Core&color=FF6B35)](https://github.com/saucebase-dev/core)
[![License](https://img.shields.io/github/license/saucebase-dev/newsletter)](LICENSE)

</div>

> [!TIP]
> **Full documentation:** [docs.saucebase.dev/modules/newsletter](https://docs.saucebase.dev/modules/newsletter/)

Laravel newsletter signups for Saucebase: a double opt-in subscribe form that syncs subscribers to your email provider's list, on Vue or React.

A module for [Saucebase](https://github.com/saucebase-dev/saucebase), the AI-ready Laravel SaaS kit. Modules are Composer packages you add to a Saucebase app; once installed, the code is yours to change.

It collects subscribers only: you write and send your newsletters in the provider.

## Features

- **Signup section** above the footer on public pages, and a `NewsletterForm` to place anywhere
- **Double opt-in**: a signed, one-use confirmation link, with a resend when it expires
- **Brevo and Resend** out of the box; MailChimp, MailerLite and Mailcoach with their SDK
- **Built on [`spatie/laravel-newsletter`](https://github.com/spatie/laravel-newsletter)**
- **Admin settings** to turn double opt-in off, or skip it for verified users
- **Subscriber count** on the admin dashboard (Brevo only)
- **Vue and React**

## Install

**New to Saucebase?** Start a new app and pick **newsletter** when it asks for modules:

```bash
curl -fsSL https://install.saucebase.dev | bash
```

It installs PHP and Composer if they're missing. With the CLI already installed, run `saucebase new my-app` instead.

**Already have a Saucebase app?** Add it with:

```bash
php artisan saucebase:module-install newsletter
npm install && npm run build
```

## Configuration

Pick a provider by name and give it a key and a list:

```
NEWSLETTER_DRIVER=brevo          # brevo, resend, mailchimp, mailerlite, mailcoach, none
NEWSLETTER_API_KEY=your-api-key
NEWSLETTER_LIST_ID=your-list-id
```

| Driver | List ID | API key |
|---|---|---|
| `brevo` | numeric list ID (*Contacts → Lists*) | *SMTP & API → API Keys* |
| `resend` | segment ID (*Audience → Segments*) | *API Keys*, **Full access** |
| `mailchimp` | audience ID | needs `drewm/mailchimp-api` |
| `mailerlite` | group ID | needs `mailerlite/mailerlite-php` |
| `mailcoach` | list UUID | needs `spatie/mailcoach-sdk-php` |
| `none` | — | stores nothing |

There is no default provider. Until `NEWSLETTER_DRIVER` is set, the signup section is hidden and signups are refused. Set it to match your key: with the wrong driver, signups end on a "Something went wrong" page and the provider's error is in your log.

Brevo and Resend are tested against live accounts. The other three follow their Spatie driver and still need a live check.

Someone who opted out of all your Resend emails is opted back in only when they prove the address is theirs: by the confirmation email, or signed in with a verified account. With double opt-in off, their opt-out stays.

Double opt-in and "skip confirmation for verified users" are switches in the admin panel, under **Settings → Newsletter**. The confirmation email is queued, so run a queue worker.

The [docs](https://docs.saucebase.dev/modules/newsletter/) cover the other variables, custom drivers, the fields sent to each provider, and placing the form yourself.

## Demo data

This module has no seeders or demo data.

## License

MIT. See [LICENSE](LICENSE).
