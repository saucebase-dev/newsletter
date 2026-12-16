import { expect, test } from '@e2e/fixtures';

test.describe('Newsletter form', () => {
    test('shows on public pages', async ({ page }) => {
        for (const url of ['/', '/terms']) {
            await page.goto(url);

            await expect(page.getByTestId('newsletter-form')).toBeVisible();
        }
    });

    // Signing up for the app doesn't subscribe anyone to the newsletter.
    test('shows to signed-in users too', async ({
        page,
        credentials,
        loginAs,
    }) => {
        await loginAs(credentials.user);
        await page.goto('/');

        await expect(page.getByTestId('newsletter-form')).toBeVisible();
    });

    // The section can't tell when they confirm from their mail app, so the step
    // left to do is a toast and the section only thanks them.
    test('toasts the confirmation step and remembers the thank-you', async ({
        page,
    }) => {
        await page.goto('/');
        await page.getByTestId('newsletter-email').fill('remember@example.com');
        await page.getByTestId('newsletter-submit').click();
        await expect(
            page.getByText(
                'We sent a confirmation link to remember@example.com. Click it to finish signing up.',
            ),
        ).toBeVisible();
        await expect(page.getByTestId('newsletter-sent')).toContainText(
            'Thanks for subscribing',
        );

        await page.reload();
        await expect(page.getByTestId('newsletter-sent')).toContainText(
            'Thanks for subscribing',
        );

        await page.getByTestId('newsletter-change-email').click();
        await page.reload();
        await expect(page.getByTestId('newsletter-form')).toBeVisible();
    });

    test('a remembered subscription turns the section into a thank-you', async ({
        page,
    }) => {
        await page.addInitScript(() =>
            localStorage.setItem(
                'newsletter',
                JSON.stringify({
                    state: 'subscribed',
                    email: 'ada@example.com',
                }),
            ),
        );
        await page.goto('/');

        await expect(page.getByTestId('newsletter-subscribed')).toContainText(
            'ada@example.com',
        );
        // Reassurance is for handing over an email; they already have.
        await expect(page.getByTestId('newsletter-privacy')).toBeHidden();

        await page.getByTestId('newsletter-change-email').click();
        await expect(page.getByTestId('newsletter-form')).toBeVisible();
        await expect(page.getByTestId('newsletter-privacy')).toBeVisible();
    });
});
