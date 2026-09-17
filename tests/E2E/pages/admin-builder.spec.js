import { test, expect } from '@playwright/test';
import { routePath } from '../helpers/routes.js';

test.describe('Admin Page Builder Flow', () => {
    test('page builder rejects unauthenticated or unauthorized access', async ({ page }) => {
        const response = await page.goto(routePath('admin.builder'));
        const status = response ? response.status() : 200;
        const currentUrl = page.url();

        expect(status === 403 || status === 401 || currentUrl.includes(routePath('login'))).toBe(true);
    });
});
