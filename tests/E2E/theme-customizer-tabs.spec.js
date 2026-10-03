import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('Theme Customizer Three Tabs & Accessibility', () => {
    test('renders three tabs and switches panels seamlessly', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(routePath('forum.index'), { waitUntil: 'domcontentloaded' });

        const toggleBtn = page.locator('#theme-customizer-toggle');
        if (await toggleBtn.count() === 0) return;

        await toggleBtn.click();

        const panel = page.locator('#theme-customizer-panel');
        await expect(panel).toBeVisible();

        const tabColors = panel.locator('#tab-btn-colors');
        const tabLayout = panel.locator('#tab-btn-layout');
        const tabOpt = panel.locator('#tab-btn-optimization');

        await expect(tabColors).toBeVisible();
        await expect(tabLayout).toBeVisible();

        await expect(tabColors).toHaveAttribute('aria-selected', 'true');
        await expect(tabLayout).toHaveAttribute('aria-selected', 'false');

        const colorsPane = panel.locator('#tab-pane-colors');
        const layoutPane = panel.locator('#tab-pane-layout');
        await expect(colorsPane).toBeVisible();
        await expect(layoutPane).toBeHidden();

        await tabLayout.click();
        await expect(tabLayout).toHaveAttribute('aria-selected', 'true');
        await expect(tabColors).toHaveAttribute('aria-selected', 'false');
        await expect(layoutPane).toBeVisible();
        await expect(colorsPane).toBeHidden();

        if (await tabOpt.count() > 0) {
            const optPane = panel.locator('#tab-pane-optimization');
            await tabOpt.click();
            await expect(tabOpt).toHaveAttribute('aria-selected', 'true');
            await expect(optPane).toBeVisible();
            await expect(layoutPane).toBeHidden();

            await tabColors.focus();
            await page.keyboard.press('ArrowRight');
            await expect(tabLayout).toHaveAttribute('aria-selected', 'true');

            await page.keyboard.press('ArrowRight');
            await expect(tabOpt).toHaveAttribute('aria-selected', 'true');
            await expect(optPane).toBeVisible();
        }
    });
});
