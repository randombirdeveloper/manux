import { test, expect } from '@playwright/test';

test.describe('Home Page Flow', () => {
    test('renders default theme structure and navigation', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('.site-shell, body')).toBeVisible();
        await expect(page.locator('header.site-header')).toBeVisible();
        await expect(page.locator('nav.navbar, nav.site-header__nav')).toBeVisible();

        const stylesheetLink = page.locator('link[href*="style.css"]');
        if (await stylesheetLink.count() > 0) {
            await expect(stylesheetLink.first()).toHaveAttribute('rel', 'stylesheet');
        }
    });
});
