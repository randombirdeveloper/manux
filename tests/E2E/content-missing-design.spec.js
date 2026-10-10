import { test, expect } from '@playwright/test';

test.describe('Content Missing View Design', () => {
    test('renders polished content missing page matching theme (EN)', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        const response = await page.goto('/thread/non-existent-topic-999999?lang=en', { waitUntil: 'domcontentloaded' });
        expect(response.status()).toBe(404);

        const card = page.locator('.content-missing-card');
        await expect(card).toBeVisible();

        const title = page.locator('.content-missing-title');
        await expect(title).toBeVisible();

        const searchForm = page.locator('.content-missing-search-form');
        await expect(searchForm).toBeVisible();

        const navCards = page.locator('.content-missing-nav-card');
        await expect(navCards).toHaveCount(3);

        const criticalErrors = consoleErrors.filter(err =>
            !err.includes('favicon.ico') &&
            !err.includes('Failed to load resource: the server responded with a status of 404')
        );
        expect(criticalErrors).toHaveLength(0);
    });

    test('renders polished content missing page matching theme (TR)', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        const response = await page.goto('/thread/non-existent-topic-999999?lang=tr', { waitUntil: 'domcontentloaded' });
        expect(response.status()).toBe(404);

        const card = page.locator('.content-missing-card');
        await expect(card).toBeVisible();

        const title = page.locator('.content-missing-title');
        await expect(title).toBeVisible();
        await expect(title).toContainText('Konu');

        await page.screenshot({ path: '/home/syrox/.gemini/antigravity/brain/356bad4b-dfda-424c-a429-34f9b74ad2dd/scratch/content_missing_screenshot_tr.png', fullPage: true });

        const criticalErrors = consoleErrors.filter(err =>
            !err.includes('favicon.ico') &&
            !err.includes('Failed to load resource: the server responded with a status of 404')
        );
        expect(criticalErrors).toHaveLength(0);
    });
});
