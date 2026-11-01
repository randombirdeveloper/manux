import { test, expect } from '@playwright/test';

test.describe('Navigation reliability', () => {
    test('content stays visible after rapid successive navigations', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' });

        const clicked = await page.evaluate(() => {
            const anchors = Array.from(document.querySelectorAll('a[href]'))
                .filter((anchor) => anchor.origin === window.location.origin && anchor.getAttribute('hx-boost') !== 'false' && !anchor.hasAttribute('data-full-navigation') && !anchor.hash)
                .slice(0, 6);
            anchors.forEach((anchor) => anchor.click());
            return anchors.length;
        });
        expect(clicked).toBeGreaterThan(1);

        await expect(page.locator('#main-content')).toBeVisible({ timeout: 15000 });
        await expect(page.locator('#main-content.page-content-pending')).toHaveCount(0, { timeout: 15000 });
        await expect(page.locator('body.is-page-transitioning')).toHaveCount(0, { timeout: 15000 });
        await expect(page.locator('body.is-page-assets-pending')).toHaveCount(0, { timeout: 15000 });
    });

    test('previous page stays visible while a slow navigation request is in flight', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.route('**/leaderboard*', async (route) => {
            await new Promise((resolve) => setTimeout(resolve, 1500));
            await route.continue();
        });

        await page.evaluate(() => {
            const link = document.createElement('a');
            link.id = 'slow-navigation-test-link';
            link.href = '/leaderboard';
            link.textContent = 'Leaderboard';
            document.body.appendChild(link);
            window.htmx.process(link);
        });

        await page.locator('#slow-navigation-test-link').click({ noWaitAfter: true });
        await expect(page.locator('body')).toHaveClass(/is-page-transitioning/, { timeout: 2000 });
        await expect(page.locator('#main-content')).toHaveCSS('visibility', 'visible');
        await expect(page.locator('#main-content')).not.toHaveClass(/page-content-pending/);
    });

    test('hover prefetch does not add prefetch links to the document head', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' });

        await page.locator('a[href]:visible').first().dispatchEvent('mouseover');
        await page.waitForTimeout(300);

        await expect(page.locator('head link[rel="prefetch"]')).toHaveCount(0);
    });
});
