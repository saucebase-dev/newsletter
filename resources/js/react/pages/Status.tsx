import { Button } from '@/components/ui/button';
import CardLayout from '@/layouts/CardLayout';
import { Form } from '@inertiajs/react';
import { useT } from '@saucebase/react/i18n';
import { Check, Clock, Mail, TriangleAlert } from 'lucide-react';
import { useEffect } from 'react';
import { remember } from '../../lib/subscription';

interface StatusProps {
    state: 'pending' | 'confirmed' | 'expired' | 'failed';
    email?: string;
    resendUrl?: string;
}

export default function Status({ state, email, resendUrl }: StatusProps) {
    const t = useT();

    // So the signup form shows this outcome on the next page too.
    useEffect(() => {
        if (email && (state === 'pending' || state === 'confirmed')) {
            remember(state === 'confirmed' ? 'subscribed' : 'pending', email);
        }
    }, [state, email]);

    const title = {
        pending: t('Check your inbox'),
        confirmed: t("You're subscribed"),
        expired: t('Confirmation link no longer valid'),
        failed: t('Something went wrong'),
    }[state];

    const Icon = {
        pending: Mail,
        confirmed: Check,
        expired: Clock,
        failed: TriangleAlert,
    }[state];

    const description = {
        pending: email
            ? t(
                  'We sent a confirmation link to :email. Click it to finish signing up.',
                  { email },
              )
            : t(
                  'We sent you a confirmation link. Click it to finish signing up.',
              ),
        confirmed: t(
            "You're all set to receive our emails. Unsubscribe at any time.",
        ),
        expired: t('This link is no longer valid. Request a new one below.'),
        failed: t(
            "We couldn't complete your subscription. Please try again later.",
        ),
    }[state];

    return (
        <CardLayout
            title={title}
            icon={
                <span
                    className={`flex size-12 items-center justify-center rounded-full ${state === 'failed' || state === 'expired' ? 'bg-destructive' : 'bg-primary'}`}
                    data-testid="newsletter-status-icon"
                >
                    <Icon className="size-6 text-white" />
                </span>
            }
            description={description}
            outside={
                <a
                    href="/"
                    className="text-muted-foreground mt-6 block text-center text-sm"
                >
                    {t('Back to homepage')}
                </a>
            }
        >
            <div data-testid="newsletter-status" data-state={state}>
                {state === 'expired' && resendUrl && (
                    <Form
                        action={resendUrl}
                        method="post"
                        data-testid="newsletter-resend-form"
                        disableWhileProcessing
                    >
                        <Button type="submit" className="w-full">
                            {t('Resend confirmation email')}
                        </Button>
                    </Form>
                )}
            </div>
        </CardLayout>
    );
}
