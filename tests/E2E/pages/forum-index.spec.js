import { test, expect } from '@playwright/test';
import { routePath } from '../helpers/routes.js';

test.describe('Forum Index and Categories Flow', () => {
    test('renders category list and forum blocks', async ({ page }) => {
        await page.goto(routePath('categories.index'));
        await expect(page.locator('main.site-main, main')).toBeVisible();

        const categoryBlocks = page.locator('.category-block, .card');
        await expect(categoryBlocks.first()).toBeVisible();
    });
});
