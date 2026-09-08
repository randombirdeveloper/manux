import { test, expect } from '@playwright/test';

test.describe('Forum Index and Categories Flow', () => {
    test('renders category list and forum blocks', async ({ page }) => {
        await page.goto('/categories');
        await expect(page.locator('main.site-main, main')).toBeVisible();

        const categoryBlocks = page.locator('.category-block, .card');
        await expect(categoryBlocks.first()).toBeVisible();
    });
});
