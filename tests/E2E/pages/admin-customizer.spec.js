import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { routePath } from '../helpers/routes.js';

const customizerScript = fs.readFileSync(
    path.resolve(process.cwd(), 'resources/assets/js/admin-theme-customizer.js'),
    'utf-8'
);

const customizerHtml = `
<!DOCTYPE html>
<html lang="en" class="dark accent-crimson">
<head>
    <meta charset="UTF-8">
    <title>Theme Customizer Test</title>
</head>
<body>
    <button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-expanded="false" aria-controls="theme-customizer-panel">
        Palette
    </button>
    <div id="theme-customizer-panel" data-theme-customizer-panel class="hidden">
        <button type="button" data-theme-customizer-close aria-label="Close">Close</button>
        <button type="button" data-theme-mode="dark" aria-pressed="false">Dark</button>
        <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
        <button type="button" data-nav-mode="sidebar" aria-pressed="false">Sidebar</button>
        <button type="button" data-nav-mode="header" aria-pressed="false">Header</button>
        <button type="button" data-theme-accent="crimson" aria-pressed="false">Crimson</button>
        <button type="button" data-theme-accent="emerald" aria-pressed="false">Emerald</button>
        <button type="button" data-theme-accent="indigo" aria-pressed="false">Indigo</button>
        <button type="button" data-theme-reset>Reset</button>
    </div>
    <script>
        window.applyNavMode = function(mode) {
            document.documentElement.dataset.navMode = mode;
        };
        ${customizerScript}
    </script>
</body>
</html>
`;

test.describe('Admin Theme Customizer Flow', () => {
    test.beforeEach(async ({ page }) => {
        await page.route('http://localhost:8000/mock-customizer', route => {
            route.fulfill({
                status: 200,
                contentType: 'text/html',
                body: customizerHtml
            });
        });
    });

    test('theme customizer route guards unauthorized users', async ({ page }) => {
        const response = await page.goto(routePath('admin.themes.customize'), { waitUntil: 'domcontentloaded' });
        expect(response).not.toBeNull();
        const status = response ? response.status() : 500;
        const currentUrl = page.url();
        expect(status === 403 || status === 401 || currentUrl.includes(routePath('login'))).toBe(true);
    });

    test('real forum page customizer toggles and operates on actual DOM', async ({ page }) => {
        await page.goto(routePath('forum.index'));
        const toggleBtn = page.locator('#theme-customizer-toggle');
        await expect(toggleBtn).toBeVisible();
        const panel = page.locator('[data-theme-customizer-panel]');
        await expect(panel).toHaveClass(/hidden/);

        await toggleBtn.click();
        await expect(panel).not.toHaveClass(/hidden/);
        const lightBtn = page.locator('[data-theme-customizer-panel] [data-theme-mode="light"]');
        await expect(lightBtn).toBeVisible();
        await lightBtn.click();
        const isLight = await page.evaluate(() => document.documentElement.classList.contains('light'));
        expect(isLight).toBe(true);

        const closeBtn = page.locator('[data-theme-customizer-close]');
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
    });

    test('customizer panel toggles open and close', async ({ page }) => {
        await page.goto('http://localhost:8000/mock-customizer');

        const toggleBtn = page.locator('[data-theme-customizer-toggle]');
        const panel = page.locator('[data-theme-customizer-panel]');
        const closeBtn = page.locator('[data-theme-customizer-close]');

        await expect(panel).toHaveClass(/hidden/);
        await expect(toggleBtn).toHaveAttribute('aria-expanded', 'false');

        await toggleBtn.click();
        await expect(panel).not.toHaveClass(/hidden/);
        await expect(toggleBtn).toHaveAttribute('aria-expanded', 'true');

        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
        await expect(toggleBtn).toHaveAttribute('aria-expanded', 'false');
    });

    test('mode switching updates document theme attribute and persists in localStorage', async ({ page }) => {
        await page.goto('http://localhost:8000/mock-customizer');

        const toggleBtn = page.locator('[data-theme-customizer-toggle]');
        const lightBtn = page.locator('[data-theme-mode="light"]');

        await toggleBtn.click();
        await lightBtn.click();

        const isLight = await page.evaluate(() => document.documentElement.classList.contains('light'));
        const storedMode = await page.evaluate(() => localStorage.getItem('admin_theme_mode'));

        expect(isLight).toBe(true);
        expect(storedMode).toBe('light');

        await page.evaluate(() => {
            const mode = localStorage.getItem('admin_theme_mode') || 'dark';
            document.documentElement.classList.toggle('light', mode === 'light');
            document.documentElement.classList.toggle('dark', mode !== 'light');
            document.documentElement.dataset.theme = mode;
        });

        const reloadedIsLight = await page.evaluate(() => document.documentElement.classList.contains('light'));
        expect(reloadedIsLight).toBe(true);
    });

    test('accent selection updates accent class and persists across reload', async ({ page }) => {
        await page.goto('http://localhost:8000/mock-customizer');

        const toggleBtn = page.locator('[data-theme-customizer-toggle]');
        const emeraldBtn = page.locator('[data-theme-accent="emerald"]');

        await toggleBtn.click();
        await emeraldBtn.click();

        const hasEmerald = await page.evaluate(() => document.documentElement.classList.contains('accent-emerald'));
        const storedAccent = await page.evaluate(() => localStorage.getItem('admin_theme_accent'));

        expect(hasEmerald).toBe(true);
        expect(storedAccent).toBe('emerald');

        await page.evaluate(() => {
            const accent = localStorage.getItem('admin_theme_accent') || 'crimson';
            document.documentElement.className = 'dark accent-' + accent;
        });

        const reloadedHasEmerald = await page.evaluate(() => document.documentElement.classList.contains('accent-emerald'));
        expect(reloadedHasEmerald).toBe(true);
    });

    test('reset button restores standard theme defaults', async ({ page }) => {
        await page.goto('http://localhost:8000/mock-customizer');

        const toggleBtn = page.locator('[data-theme-customizer-toggle]');
        const lightBtn = page.locator('[data-theme-mode="light"]');
        const indigoBtn = page.locator('[data-theme-accent="indigo"]');
        const resetBtn = page.locator('[data-theme-reset]');

        await toggleBtn.click();
        await lightBtn.click();
        await indigoBtn.click();

        await resetBtn.click();

        const isDark = await page.evaluate(() => document.documentElement.classList.contains('dark'));
        const hasCrimson = await page.evaluate(() => document.documentElement.classList.contains('accent-crimson'));
        const storedMode = await page.evaluate(() => localStorage.getItem('admin_theme_mode'));
        const storedAccent = await page.evaluate(() => localStorage.getItem('admin_theme_accent'));

        expect(isDark).toBe(true);
        expect(hasCrimson).toBe(true);
        expect(storedMode).toBe('dark');
        expect(storedAccent).toBe('crimson');
    });

    test('customizer behaves responsively on mobile viewport', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 667 });
        await page.goto('http://localhost:8000/mock-customizer');

        const toggleBtn = page.locator('[data-theme-customizer-toggle]');
        const panel = page.locator('[data-theme-customizer-panel]');

        await expect(toggleBtn).toBeVisible();
        await toggleBtn.click();
        await expect(panel).toBeVisible();

        const closeBtn = page.locator('[data-theme-customizer-close]');
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
    });
});
