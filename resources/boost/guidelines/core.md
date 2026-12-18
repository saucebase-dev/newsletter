## Newsletter module

`modules/newsletter` (namespace `Modules\Newsletter`) collects double opt-in newsletter signups and
writes confirmed ones to the provider's list (Brevo, Resend, …) through `spatie/laravel-newsletter`. It ships a status page, a
`NewsletterForm` component for each stack, and an admin subscriber-count widget.

- With double opt-in on, nothing reaches the provider until the signed confirmation link is clicked. `store()` subscribes directly only when the admin settings say so (double opt-in off, or a verified user's own email).
- Everything the confirm step writes travels in the signed URL; never read it from anywhere else.
- The module's config replaces Spatie's whole `newsletter` key (`replaceConfig`), never merges into it.

Activate the `saucebase-newsletter-development` skill before changing this module.
