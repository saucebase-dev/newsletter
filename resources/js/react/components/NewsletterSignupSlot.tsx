import { usePage } from '@inertiajs/react';
import { NewsletterSignup } from './NewsletterSignup';

/**
 * Reads the page; the section itself takes none, so its stories need no page.
 * Hidden until a provider is chosen (NEWSLETTER_DRIVER).
 */
export function NewsletterSignupSlot() {
    const { newsletter } = usePage().props;

    if (!newsletter?.enabled) {
        return null;
    }

    return <NewsletterSignup />;
}
