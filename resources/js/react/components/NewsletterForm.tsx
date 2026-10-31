import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupInput } from '@/components/ui/input-group';
import { Separator } from '@/components/ui/separator';
import { useForm } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';
import { useState, type FormEvent } from 'react';

export function NewsletterForm() {
    const t = useT();
    const form = useForm({ name: '', email: '' });

    /** The address the confirmation went to; set, it replaces the form. */
    const [sentTo, setSentTo] = useState<string | null>(null);

    function subscribe(event: FormEvent) {
        event.preventDefault();
        form.post(route('newsletter.subscribe'), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setSentTo(form.data.email);
                form.reset();
            },
        });
    }

    return (
        <>
            {sentTo ? (
                <div
                    className="mx-auto flex max-w-xl flex-col items-center gap-2"
                    data-testid="newsletter-sent"
                >
                    <p className="text-foreground text-base font-semibold">
                        {t('Check your inbox')}
                    </p>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'We sent a confirmation link to :email. Click it to finish signing up.',
                            { email: sentTo },
                        )}
                    </p>
                    <button
                        type="button"
                        className="text-muted-foreground hover:text-foreground cursor-pointer text-sm underline underline-offset-2"
                        data-testid="newsletter-change-email"
                        onClick={() => setSentTo(null)}
                    >
                        {t('Use a different email')}
                    </button>
                </div>
            ) : (
                <form
                    className="mx-auto flex max-w-xl items-center gap-2"
                    data-testid="newsletter-form"
                    onSubmit={subscribe}
                >
                    <label htmlFor="newsletter-name" className="sr-only">
                        {t('Name')}
                    </label>
                    <label htmlFor="newsletter-email" className="sr-only">
                        {t('Email address')}
                    </label>
                    <InputGroup className="bg-muted/90 border-muted-foreground/20 h-auto min-w-0 flex-auto rounded-full shadow-none">
                        <InputGroupInput
                            id="newsletter-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            type="text"
                            name="name"
                            autoComplete="given-name"
                            disabled={form.processing}
                            placeholder={t('Your name')}
                            className="w-32 flex-none px-6 py-2.5 text-sm font-semibold"
                        />
                        <Separator
                            orientation="vertical"
                            className="bg-muted-foreground/20 h-5!"
                        />
                        <InputGroupInput
                            id="newsletter-email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                            type="email"
                            name="email"
                            required
                            autoComplete="email"
                            disabled={form.processing}
                            placeholder={t('Enter your email')}
                            className="px-6 py-2.5 text-sm font-semibold"
                            data-testid="newsletter-email"
                        />
                    </InputGroup>
                    <Button
                        type="submit"
                        data-testid="newsletter-submit"
                        disabled={form.processing}
                        className="h-auto shrink-0 rounded-full px-6 py-2.5 text-sm font-semibold"
                    >
                        {t('Subscribe')}
                    </Button>
                </form>
            )}
            {form.errors.email && (
                <p className="text-destructive mt-2 text-sm">
                    {form.errors.email}
                </p>
            )}
            {form.errors.name && (
                <p className="text-destructive mt-2 text-sm">
                    {form.errors.name}
                </p>
            )}
        </>
    );
}
