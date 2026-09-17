import { test, expect } from '@playwright/test';

test.describe('Dual Layout Mode E2E Verification', () => {
    test('renders classic layout by default with header and single search input', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await expect(page.locator('#site-header')).toBeVisible();
        await expect(page.locator('#global-search-input')).toHaveCount(1);
        await expect(page.locator('a[href="#main-content"]')).toHaveCount(1);
    });

    test('renders sidebar layout in preview mode with compact header and navigation', async ({ page }) => {
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        await expect(page.locator('.layout-preview-banner')).toBeVisible();
        await expect(page.locator('.header-compact')).toBeVisible();
        await expect(page.locator('.layout-sidebar')).toBeVisible();
        await expect(page.locator('#sidebar-nav')).toBeVisible();
        await expect(page.locator('#sidebar-toggle')).toBeVisible();
        await expect(page.locator('#global-search-input')).toHaveCount(1);
        await expect(page.locator('a[href="#main-content"]')).toHaveCount(1);
    });

    test('toggles sidebar state on desktop when toggle button clicked in preview mode', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#sidebar-toggle');
        const layout = page.locator('.layout-sidebar');

        await expect(layout).toHaveAttribute('data-sidebar-state', 'full');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'icons');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'closed');

        await toggle.click();
        await expect(layout).toHaveAttribute('data-sidebar-state', 'full');
    });

    test('opens and closes mobile off-canvas drawer on mobile viewport', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/?preview_layout=sidebar', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#sidebar-toggle');
        await toggle.click();

        await expect(page.locator('body')).toHaveAttribute('data-mobile-sidebar-open', 'true');

        await page.keyboard.press('Escape');
        await expect(page.locator('body')).not.toHaveAttribute('data-mobile-sidebar-open', 'true');
    });
});
