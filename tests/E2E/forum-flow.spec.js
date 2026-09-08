import { test, expect } from '@playwright/test';

test.describe('Forum Core User Flows', () => {
    test('homepage displays threads and supports navigation', async ({ page }) => {
        await page.goto('/');
        await expect(page).toHaveTitle(/Forum/i);

        const threadLinks = page.locator('a[href*="/threads/"]');
        await expect(threadLinks.first()).toBeVisible();
        await threadLinks.first().click();
        await expect(page.locator('h1')).toBeVisible();
    });

    test('thread detail displays posts and interactive elements', async ({ page }) => {
        await page.goto('/threads/1');
        await expect(page.locator('[data-live-thread], article, .postbit').first()).toBeVisible();
    });

    test('authentication modal or page displays credentials form', async ({ page }) => {
        await page.goto('/login');
        const emailInput = page.locator('input[type="email"], input[name="email"]');
        const passwordInput = page.locator('input[type="password"]');

        await expect(emailInput).toBeVisible();
        await expect(passwordInput).toBeVisible();
    });
});
