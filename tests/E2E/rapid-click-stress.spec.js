import { test, expect } from '@playwright/test';

test.describe('Rapid Click and Last-Click-Wins Navigation Stress Test', () => {
    test('rapid multi-clicks across category, discussions and leaderboard enforce last-click-wins', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        // Add artificial network delay on navigation requests to simulate race conditions
        await page.route('**/*', async (route) => {
            const url = route.request().url();
            if (url.includes('/threads') || url.includes('/categories') || url.includes('/leaderboard')) {
                await new Promise(r => setTimeout(r, 100));
            }
            await route.continue();
        });

        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const threadsLink = page.locator('a[href*="/threads"]').first();
        await expect(threadsLink).toBeVisible();

        // 1. Rapid successive clicks between Threads and Home: Threads clicked, then Home clicked quickly
        // Home is clicked last, so Home ("/") must win and settle
        const homeLink = page.locator('a[href="/"], .site-header__brand, .site-logo a').first();
        await expect(homeLink).toBeVisible();

        await threadsLink.click({ delay: 10 });
        await homeLink.click({ delay: 10 });

        await expect(page).toHaveURL(/\/$/, { timeout: 10000 });
        await expect(page.locator('#main-content')).toBeVisible();

        // Ensure no lingering busy/inert or transitioning states
        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 5000 });
        await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');
        await expect(page.locator('#main-content')).not.toHaveAttribute('inert', '');

        // 2. Rapid repeated clicks on the exact same link (multi-click)
        for (let i = 0; i < 4; i++) {
            threadsLink.click({ delay: 5 }).catch(() => {});
        }
        await threadsLink.click();

        await expect(page).toHaveURL(/\/threads/, { timeout: 10000 });
        await expect(page.locator('#main-content')).toBeVisible();
        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 5000 });
        await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');
        await expect(page.locator('#main-content')).not.toHaveAttribute('inert', '');

        // 3. Verify no invisible overlay blocks clicks
        const isBlocked = await page.evaluate(() => {
            const point = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
            if (!point) return false;
            const blocker = point.closest('.notification-drawer-backdrop:not([hidden]), .spotlight-backdrop:not([hidden]), .modal-backdrop.is-open, .profile-mod-overlay.is-open');
            return Boolean(blocker);
        });
        expect(isBlocked).toBe(false);

        // 4. Normal subsequent navigation works smoothly without refresh
        await homeLink.click();
        await expect(page).toHaveURL(/\/$/, { timeout: 10000 });
        await expect(page.locator('#main-content')).toBeVisible();
        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/);
        await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');

        const importErrors = consoleErrors.filter(err => err.includes('Cannot use import statement outside a module'));
        expect(importErrors).toEqual([]);
    });
});
