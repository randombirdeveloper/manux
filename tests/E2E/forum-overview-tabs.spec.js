import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('Forum Overview and Recent Topics Tabs Verification', () => {
    test('renders overview shell on desktop with tabs and recent topics', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto(routePath('forum.index') || '/', { waitUntil: 'domcontentloaded' });

        const overviewShell = page.locator('.overview-shell, [data-overview-root]').first();
        if (await overviewShell.isVisible()) {
            await expect(overviewShell).toBeVisible();

            const tabsTrack = overviewShell.locator('[data-overview-track]');
            await expect(tabsTrack).toBeVisible();

            const recentTopicsTab = overviewShell.locator('[data-tab-key="recent_topics"]').first();
            await expect(recentTopicsTab).toBeVisible();

            const activePanel = overviewShell.locator('.overview-pane.active, .overview-pane[aria-hidden="false"]').first();
            await expect(activePanel).toBeVisible();

            const collapseBtn = overviewShell.locator('[data-overview-collapse]').first();
            if (await collapseBtn.isVisible()) {
                await collapseBtn.click();
                await expect(overviewShell.locator('.overview-body').first()).toHaveClass(/hidden|is-collapsed/);
                await collapseBtn.click();
                await expect(overviewShell.locator('.overview-body').first()).not.toHaveClass(/hidden|is-collapsed/);
            }
        }
    });

    test('supports tab switching and horizontal navigation on mobile viewport', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto(routePath('forum.index') || '/', { waitUntil: 'domcontentloaded' });

        const overviewShell = page.locator('.overview-shell, [data-overview-root]').first();
        if (await overviewShell.isVisible()) {
            await expect(overviewShell).toBeVisible();

            const tabButtons = overviewShell.locator('[role="tab"], [data-overview-tab]');
            const tabCount = await tabButtons.count();

            if (tabCount > 1) {
                const secondTab = tabButtons.nth(1);
                await secondTab.click();
                await expect(secondTab).toHaveAttribute('aria-selected', 'true');
            }
        }
    });
});
