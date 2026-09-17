import { test, expect } from '@playwright/test';

test.describe('Debug Toolbar Theme Palette and Sidebar F5 Persistence', () => {
    test('debug toolbar trigger and panel match theme primary palette', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        const trigger = page.locator('#debug-toolbar-trigger');
        await expect(trigger).toBeVisible();

        const triggerIcon = page.locator('.debug-toolbar-trigger__icon');
        const iconColor = await triggerIcon.evaluate(el => window.getComputedStyle(el).color);
        expect(iconColor).toBe('rgb(235, 21, 54)');

        await trigger.click();
        const panel = page.locator('#debug-toolbar-panel');
        await expect(panel).toBeVisible();

        const panelTopBorder = await panel.evaluate(el => window.getComputedStyle(el).borderTopColor);
        expect(panelTopBorder).toBe('rgb(235, 21, 54)');

        const panelIcon = page.locator('.debug-toolbar-panel__icon');
        const panelIconColor = await panelIcon.evaluate(el => window.getComputedStyle(el).color);
        expect(panelIconColor).toBe('rgb(235, 21, 54)');

        await page.screenshot({ path: '/home/syrox/.gemini/antigravity-ide/brain/1288f91f-30a6-47c5-9292-5789e8d639bb/debug_primary_verified.png' });

        await page.evaluate(() => {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
        });

        const lightIconColor = await triggerIcon.evaluate(el => window.getComputedStyle(el).color);
        expect(lightIconColor).toBe('rgb(235, 21, 54)');

        await page.screenshot({ path: '/home/syrox/.gemini/antigravity-ide/brain/1288f91f-30a6-47c5-9292-5789e8d639bb/debug_light_primary_verified.png' });
    });

    test('sidebar retains icons state across F5 page reload without width glitch', async ({ page, context }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#sidebar-toggle');
        const layout = page.locator('.layout-sidebar');
        const nav = page.locator('#sidebar-nav');

        await expect(layout).toHaveAttribute('data-sidebar-state', 'full');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'icons');
        await expect(nav).toHaveAttribute('data-sidebar-state', 'icons');
        await expect(nav).toHaveCSS('width', '64px');

        await page.reload({ waitUntil: 'domcontentloaded' });

        await expect(layout).toHaveAttribute('data-sidebar-state', 'icons');
        await expect(nav).toHaveAttribute('data-sidebar-state', 'icons');
        await expect(nav).toHaveCSS('width', '64px');

        await page.screenshot({ path: '/home/syrox/.gemini/antigravity-ide/brain/1288f91f-30a6-47c5-9292-5789e8d639bb/sidebar_icons_reloaded.png' });
    });

    test('sidebar retains closed state across F5 page reload without width glitch', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#sidebar-toggle');
        const layout = page.locator('.layout-sidebar');
        const nav = page.locator('#sidebar-nav');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'icons');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'closed');
        await expect(nav).toHaveAttribute('data-sidebar-state', 'closed');
        await expect(nav).toHaveCSS('width', '0px');

        await page.reload({ waitUntil: 'domcontentloaded' });

        await expect(layout).toHaveAttribute('data-sidebar-state', 'closed');
        await expect(nav).toHaveAttribute('data-sidebar-state', 'closed');
        await expect(nav).toHaveCSS('width', '0px');
    });
});
