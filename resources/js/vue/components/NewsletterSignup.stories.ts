import preview from '@/.storybook/preview';
import { expect } from 'storybook/test';
import {
    forget,
    remember,
    type SubscriptionState,
} from '../../lib/subscription';
import NewsletterSignup from './NewsletterSignup.vue';

/** Seeds this browser's remembered signup, as a past visit would have. */
const remembered = (state: SubscriptionState) => () => {
    remember(state, 'ada@example.com');

    return () => forget();
};

/** The newsletter section at the foot of every public page. */
const meta = preview.meta({
    title: 'Newsletter/NewsletterSignup',
    component: NewsletterSignup,
    beforeEach: () => forget(),
});
export default meta;

/** A first visit: the form, with the privacy note. It asks for an email and nothing else. */
export const Empty = meta.story({
    play: async ({ canvas }) => {
        await expect(canvas.getByTestId('newsletter-form')).toBeVisible();
        await expect(canvas.getAllByRole('textbox')).toHaveLength(1);
        await expect(
            canvas.getByRole('textbox', { name: 'Email address' }),
        ).toBeVisible();
        await expect(canvas.getByTestId('newsletter-privacy')).toBeVisible();
    },
});

/**
 * Sent a confirmation link: only a thank-you. The step left to do was a toast when
 * they subscribed, so the section stays right once they confirm from their mail app.
 */
export const ConfirmationSent = meta.story({
    beforeEach: remembered('pending'),
    play: async ({ canvas }) => {
        const section = await canvas.findByTestId('newsletter-sent');

        await expect(section).toHaveTextContent('Thanks for subscribing');
        await expect(section).not.toHaveTextContent('Almost there');
        await expect(section).not.toHaveTextContent('confirmation link');
        await expect(
            canvas.getByRole('button', { name: 'Use a different email' }),
        ).toBeVisible();
    },
});

/** Confirmed in this browser: the thank-you names the address. */
export const Subscribed = meta.story({
    beforeEach: remembered('subscribed'),
    play: async ({ canvas }) => {
        const section = await canvas.findByTestId('newsletter-subscribed');

        await expect(section).toHaveTextContent('Thanks for subscribing');
        await expect(section).toHaveTextContent(
            'ada@example.com is on the list.',
        );
    },
});
