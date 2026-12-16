import { Button } from '@/components/ui/button';
import { InputGroup, InputGroupInput } from '@/components/ui/input-group';
import { Separator } from '@/components/ui/separator';
import { useForm } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';
import { Check } from 'lucide-react';
import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { toast } from 'sonner';
import {
    afterSubmit,
    forget,
    recall,
    type RememberedSubscription,
} from '../../lib/subscription';

interface NewsletterFormProps {
    /** The shown state changed, so a wrapping section can follow it. */
    onChange?: (shown: RememberedSubscription | null) => void;
    /** Under the icon once signed up: a wrapping section puts its title here. */
    heading?: ReactNode;
}

export function NewsletterForm({
    onChange,
    heading,
}: NewsletterFormProps = {}) {
    const t = useT();
    const form = useForm({ name: '', email: '' });

    /** This browser's last signup; set, it replaces the form. */
    const [shown, setShown] = useState<RememberedSubscription | null>(null);

    // In an effect, not at render: SSR has no localStorage, and the markup must match.
    useEffect(() => setShown(recall()), []);

    useEffect(() => onChange?.(shown), [shown, onChange]);

    function subscribe(event: FormEvent) {
        event.preventDefault();
        const email = form.data.email;

        form.post(route('newsletter.subscribe'), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                const pending = afterSubmit(page.component, email);

                if (pending) {
                    setShown(pending);
                    // Said once, here: the form can't tell when they confirm from their mail app.
                    toast.info(t('Check your inbox'), {
                        testId: 'newsletter-confirm-toast',
                        description: t(
                            'We sent a confirmation link to :email. Click it to finish signing up.',
                            { email },
                        ),
                    });
                }
                form.reset();
            },
        });
    }

    /** Split around `:email` so the address can be styled inside the sentence. */
    const emailLine = t(':email is on the list.').split(':email');

    function useAnotherEmail() {
        forget();
        setShown(null);
    }

    return (
        <>
            {shown ? (
                <div
                    className="mx-auto flex max-w-xl flex-col items-center gap-3"
                    data-testid={
                        shown.state === 'pending'
                            ? 'newsletter-sent'
                            : 'newsletter-subscribed'
                    }
                >
                    <span
                        className="bg-primary flex size-16 items-center justify-center rounded-full"
                        data-testid="newsletter-state-icon"
                    >
                        <Check className="size-8 text-white" />
                    </span>
                    {heading}
                    {shown.state === 'subscribed' && (
                        <p className="text-muted-foreground text-base">
                            {emailLine[0]}
                            <strong className="text-foreground font-semibold">
                                {shown.email}
                            </strong>
                            {emailLine[1]}
                        </p>
                    )}
                    <button
                        type="button"
                        className="text-muted-foreground hover:text-foreground cursor-pointer text-base underline underline-offset-2"
                        data-testid="newsletter-change-email"
                        onClick={useAnotherEmail}
                    >
                        {shown.state === 'pending'
                            ? t('Use a different email')
                            : t('Subscribe another email')}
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
                    <InputGroup className="bg-muted/90 border-muted-foreground/20 h-auto min-w-0 flex-auto overflow-hidden rounded-full shadow-none">
                        <InputGroupInput
                            id="newsletter-name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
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
