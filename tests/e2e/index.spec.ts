import { expect, test } from '@e2e/fixtures';

test.describe('Newsletter form', () => {
    test('shows above the footer on public pages for guests', async ({
        page,
    }) => {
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
});
