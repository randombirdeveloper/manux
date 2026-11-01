import { test, expect } from '@playwright/test';
import { routePath } from '../helpers/routes.js';

test.describe('Home and Forum Index Page Flow', () => {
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

    test('renders category list and forum blocks', async ({ page }) => {
        await page.goto(routePath('categories.index'));
        await expect(page.locator('main.site-main, main')).toBeVisible();

        const categoryBlocks = page.locator('.category-block, .card');
        await expect(categoryBlocks.first()).toBeVisible();
    });
});
