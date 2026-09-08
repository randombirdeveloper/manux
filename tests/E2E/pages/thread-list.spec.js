import { test, expect } from '@playwright/test';

test.describe('Thread List Flow', () => {
    test('renders thread listings and prefix filter buttons', async ({ page }) => {
        await page.goto('/threads');
        await expect(page.locator('main.site-main, main')).toBeVisible();

        const filterBtns = page.locator('a[href*="threads?prefix="]');
        if (await filterBtns.count() > 0) {
            await expect(filterBtns.first()).toBeVisible();
        }

        const threadRows = page.locator('.thread-row, .card');
        await expect(threadRows.first()).toBeVisible();
    });
});
