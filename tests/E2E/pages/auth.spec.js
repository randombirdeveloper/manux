import { test, expect } from '@playwright/test';
import { routePath } from '../helpers/routes.js';

test.describe('Authentication Pages Flow', () => {
    test('login page renders email and password inputs with csrf protection', async ({ page }) => {
        await page.goto(routePath('login'));
        await expect(page.locator('form.auth-form')).toBeVisible();

        const emailInput = page.locator('input[name="email"]');
        const passwordInput = page.locator('input[name="password"]');
        const csrfInput = page.locator('input[name="_token"]');

        await expect(emailInput).toBeVisible();
        await expect(passwordInput).toBeVisible();
        await expect(csrfInput).toHaveCount(1);
    });

    test('register page renders username, email, and password inputs with csrf protection', async ({ page }) => {
        await page.goto(routePath('register'));
        await expect(page.locator('form.auth-form')).toBeVisible();

        const usernameInput = page.locator('input[name="username"]');
        const emailInput = page.locator('input[name="email"]');
        const passwordInput = page.locator('input[name="password"]');
        const csrfInput = page.locator('input[name="_token"]');

        await expect(usernameInput).toBeVisible();
        await expect(emailInput).toBeVisible();
        await expect(passwordInput).toBeVisible();
        await expect(csrfInput).toHaveCount(1);
    });
});
