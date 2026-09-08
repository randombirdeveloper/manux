import { test, expect } from '@playwright/test';

test.describe('Admin Page Builder Flow', () => {
    test('page builder rejects unauthenticated or unauthorized access', async ({ page }) => {
        const response = await page.goto('/admin/builder/home');
        const status = response ? response.status() : 200;
        const currentUrl = page.url();

        expect(status === 403 || status === 401 || currentUrl.includes('/login')).toBe(true);
    });
});
