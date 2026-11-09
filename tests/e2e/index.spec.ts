import { expect, test } from '@e2e/fixtures';

test.describe('Newsletter form', () => {
    test('shows above the footer on public pages', async ({ page }) => {
        for (const url of ['/', '/terms']) {
            await page.goto(url);

            const form = page.getByTestId('newsletter-form');
            await expect(form).toBeVisible();

            const formBox = await form.boundingBox();
            const footerBox = await page
                .getByTestId('footer-app-name')
                .boundingBox();

            expect(formBox!.y, `${url}: form above footer`).toBeLessThan(
                footerBox!.y,
            );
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

    test('remembers a sent confirmation across reloads', async ({ page }) => {
        await page.goto('/');
        await page.getByTestId('newsletter-email').fill('remember@example.com');
        await page.getByTestId('newsletter-submit').click();
        await expect(page.getByTestId('newsletter-sent')).toBeVisible();

        await page.reload();
        await expect(page.getByTestId('newsletter-sent')).toContainText(
            'remember@example.com',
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
                JSON.stringify({ state: 'subscribed', email: 'ada@example.com' }),
            ),
        );
        await page.goto('/');

        await expect(
            page.getByRole('heading', { name: 'Thanks for subscribing' }),
        ).toBeVisible();
        await expect(page.getByTestId('newsletter-subscribed')).toContainText(
            'ada@example.com is on the list.',
        );
        await expect(page.getByTestId('newsletter-state-icon')).toBeVisible();
        // Reassurance is for handing over an email; they already have.
        await expect(page.getByTestId('newsletter-privacy')).toBeHidden();

        await page
            .getByTestId('newsletter-change-email')
            .filter({ hasText: 'Subscribe another email' })
            .click();
        await expect(page.getByTestId('newsletter-form')).toBeVisible();
        await expect(
            page.getByRole('heading', { name: 'Subscribe to our newsletter' }),
        ).toBeVisible();
        await expect(page.getByTestId('newsletter-privacy')).toBeVisible();
    });

    test('a sent confirmation asks to check the inbox', async ({ page }) => {
        await page.goto('/');
        await page.getByTestId('newsletter-email').fill('pending@example.com');
        await page.getByTestId('newsletter-submit').click();

        await expect(
            page.getByRole('heading', { name: 'Almost there' }),
        ).toBeVisible();
        await expect(
            page.getByTestId('newsletter-change-email'),
        ).toHaveText('Use a different email');
    });
});
