import { Link, usePage } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';
import { NewsletterForm } from './NewsletterForm';

/** `site::content.after` renders on every public page; the form is only for guests. */
export function NewsletterSignup() {
    const t = useT();
    const auth = usePage().props.auth as { user?: unknown } | undefined;

    if (auth?.user != null) {
        return null;
    }

    return (
        <section className="bg-foreground/3 py-16 sm:py-24 lg:py-32">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mx-auto max-w-xl text-center">
                    <div>
                        <h2 className="text-foreground text-4xl font-semibold tracking-tight">
                            {t('Subscribe to our newsletter')}
                        </h2>
                        <p className="text-muted-foreground mt-4 mb-6 text-lg">
                            {t(
                                'Get the latest news and updates delivered to your inbox. No spam, unsubscribe anytime.',
                            )}
                        </p>
                        <NewsletterForm />
                        <p className="text-muted-foreground mt-4 text-sm">
                            {t('We care about your data.')}{' '}
                            <Link
                                href={route('privacy')}
                                className="hover:text-foreground underline underline-offset-2"
                            >
                                {t('Read our privacy policy.')}
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </section>
    );
}
