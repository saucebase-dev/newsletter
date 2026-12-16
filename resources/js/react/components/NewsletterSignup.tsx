import { Link } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';
import { useState } from 'react';
import type { RememberedSubscription } from '../../lib/subscription';
import { NewsletterForm } from './NewsletterForm';

/** `site::content.after` renders on every public page, for guests and users alike. */
export function NewsletterSignup() {
    const t = useT();

    /** Follows the form, so the heading stops asking someone who already signed up. */
    const [shown, setShown] = useState<RememberedSubscription | null>(null);

    const copy = {
        none: {
            title: t('Subscribe to our newsletter'),
            text: t(
                'Get the latest news and updates delivered to your inbox. No spam, unsubscribe anytime.',
            ),
        },
        // Pending looks the same: the confirmation step was a toast, and this
        // section can't tell when they confirm from their mail app.
        subscribed: {
            title: t('Thanks for subscribing'),
            text: t('Watch your inbox for our next update.'),
        },
    }[shown ? 'subscribed' : 'none'];

    return (
        <section className="bg-foreground/3 py-16 sm:py-24 lg:py-32">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mx-auto max-w-xl text-center">
                    <div>
                        {!shown && (
                            <>
                                <h2 className="text-foreground text-4xl font-semibold tracking-tight">
                                    {copy.title}
                                </h2>
                                <p className="text-muted-foreground mt-4 mb-6 text-lg">
                                    {copy.text}
                                </p>
                            </>
                        )}
                        <NewsletterForm
                            onChange={setShown}
                            // Signed up: the icon leads, so the title moves under it.
                            heading={
                                <>
                                    <h2 className="text-foreground mt-3 text-4xl font-semibold tracking-tight">
                                        {copy.title}
                                    </h2>
                                    <p className="text-muted-foreground mb-3 text-xl">
                                        {copy.text}
                                    </p>
                                </>
                            }
                        />
                        {!shown && (
                            <p
                                className="text-muted-foreground mt-4 text-sm"
                                data-testid="newsletter-privacy"
                            >
                                {t('We care about your data.')}{' '}
                                <Link
                                    href={route('privacy')}
                                    className="hover:text-foreground underline underline-offset-2"
                                >
                                    {t('Read our privacy policy.')}
                                </Link>
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </section>
    );
}
