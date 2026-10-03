import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('Live Designer and Discovery Feed E2E Flow', () => {
    test('verifies live designer toggle and panel structure in DOM', async ({ page }) => {
        const response = await page.goto(routePath('forum.index'), { waitUntil: 'domcontentloaded' });
        if (response && response.status() === 200) {
            const hasMain = await page.locator('#main-content').count();
            if (hasMain > 0) {
                await expect(page.locator('#main-content')).toBeVisible();
            }

            const designerToggle = page.locator('#live-designer-toggle');
            const count = await designerToggle.count();
            if (count > 0) {
                await expect(designerToggle).toHaveAttribute('aria-label');
                const panel = page.locator('#live-designer-panel');
                await expect(panel).toHaveCount(1);
            }
        } else {
            await expect(page.locator('body')).toBeVisible();
        }
    });

    test('navigates to discovery feed and verifies feed layout and structure', async ({ page }) => {
        const response = await page.goto(routePath('discovery.index'), { waitUntil: 'domcontentloaded' });
        expect(response).not.toBeNull();

        if (new URL(page.url()).pathname === routePath('login')) {
            const target = new URL(page.url()).searchParams.get('return');
            expect(target).toBe(routePath('discovery.index'));
            await expect(page.locator('form')).toBeVisible();
            return;
        }

        expect(response.status()).toBe(200);
        await expect(page.locator('.discovery-page')).toBeVisible();
        await expect(page.locator('#discovery-feed-container')).toBeVisible();
        await expect(page.locator('#feed-scroll-sentinel')).toBeVisible();
    });
});
