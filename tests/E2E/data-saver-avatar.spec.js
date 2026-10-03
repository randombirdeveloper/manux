import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('DataSaver Avatar and Linked Image Loading', () => {
    test('renders letter avatar placeholder and prevents footer language navigation on initial placeholder click', async ({ page }) => {
        await page.addInitScript(() => {
            localStorage.setItem('data_saver_level', 'high');
        });

        await page.goto(routePath('forum.index'), { waitUntil: 'domcontentloaded' });

        const avatars = page.locator('.user-avatar-wrap');
        if (await avatars.count() > 0) {
            const firstAvatar = avatars.first();
            const fallback = firstAvatar.locator('[data-avatar-fallback]');
            if (await fallback.count() > 0) {
                await expect(fallback).toBeVisible();
                const cards = firstAvatar.locator('.data-saver-image-card');
                expect(await cards.count()).toBe(0);
            }
        }

        const langSwitcher = page.locator('.language-selection-area, .language-switcher');
        if (await langSwitcher.count() > 0) {
            const flagCard = langSwitcher.locator('.data-saver-image-card').first();
            if (await flagCard.count() > 0) {
                const initialUrl = page.url();
                await flagCard.click();
                expect(page.url()).toBe(initialUrl);
            }
        }
    });
});
