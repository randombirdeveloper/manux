import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { routePath } from './helpers/routes.js';

const viewports = [
    { name: 'mobile-small', width: 320, height: 600 },
    { name: 'mobile-iphone', width: 390, height: 844 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'laptop', width: 1024, height: 768 },
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'ultrawide', width: 1920, height: 1080 },
];

const keyRoutes = [
    { path: routePath('forum.index'), expectedStatus: 200 },
    { path: routePath('categories.index'), expectedStatus: 200 },
    { path: routePath('threads.index'), expectedStatus: 200 },
    { path: routePath('login'), expectedStatus: 200 },
    { path: routePath('register'), expectedStatus: 200 },
    { path: routePath('password.request'), expectedStatus: 200 },
    { path: routePath('shop.index'), expectedStatus: 200 },
    { path: routePath('leaderboard.index'), expectedStatus: 200 },
    { path: routePath('user.profile', { username: 'admin' }), expectedStatus: 200 },
];

test.describe('Theme Shell and Route Status Verification', () => {
    for (const route of keyRoutes) {
        test(`route ${route.path} returns ${route.expectedStatus} and renders theme shell`, async ({ page }) => {
            const cspViolations = [];
            page.on('console', msg => {
                if (msg.text().includes('Content Security Policy') || msg.text().includes('violates the following')) {
                    cspViolations.push(msg.text());
                }
            });

            const response = await page.goto(route.path, { waitUntil: 'domcontentloaded' });
            expect(response).not.toBeNull();
            expect(response.status()).toBe(route.expectedStatus);

            await expect(page.locator('.site-shell')).toBeVisible();
            await expect(page.locator('#site-header')).toBeVisible();
            await expect(page.locator('#site-footer')).toBeVisible();

            expect(cspViolations.length, `CSP violations on ${route.path}: ${cspViolations.join(', ')}`).toBe(0);
        });
    }
});

test.describe('Theme Reflow and Horizontal Overflow Verification', () => {
    for (const vp of viewports) {
        test(`zero horizontal overflow on all key pages at ${vp.width}px (${vp.name})`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });

            for (const route of keyRoutes) {
                await page.goto(route.path, { waitUntil: 'domcontentloaded' });

                const overflow = await page.evaluate(() => {
                    const docWidth = document.documentElement.clientWidth;
                    const scrollWidth = document.documentElement.scrollWidth;
                    const bodyWidth = document.body ? document.body.scrollWidth : 0;
                    const overflowing = [];
                    document.querySelectorAll('*').forEach(el => {
                        if (el.scrollWidth > docWidth) {
                            overflowing.push(el.tagName + '.' + (typeof el.className === 'string' ? el.className.split(' ').slice(0, 3).join('.') : '') + '#' + el.id + '(sw=' + el.scrollWidth + ')');
                        }
                    });
                    return {
                        viewportWidth: window.innerWidth,
                        docWidth,
                        scrollWidth,
                        bodyWidth,
                        hasOverflow: scrollWidth > docWidth,
                        overflowing: overflowing.slice(0, 10),
                    };
                });

                expect(overflow.hasOverflow, `Horizontal overflow detected at ${route.path} on ${vp.name} (${vp.width}px): scrollWidth=${overflow.scrollWidth}, docWidth=${overflow.docWidth}, culprits: ${overflow.overflowing.join(', ')}`).toBe(false);
            }
        });
    }
});

test.describe('Theme Mode and Interaction Verification', () => {
    test('theme switcher toggles light and dark mode cleanly', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('html')).toBeVisible();

        const themeToggle = page.locator('#theme-toggle');
        await expect(themeToggle).toBeVisible();

        await themeToggle.click();
        await page.waitForFunction(() => {
            return document.documentElement.getAttribute('data-theme') === 'light' || document.documentElement.classList.contains('light');
        });
        const lightTheme = await page.evaluate(() => document.documentElement.getAttribute('data-theme'));
        expect(lightTheme).toBe('light');

        await themeToggle.click();
        await page.waitForFunction(() => {
            return document.documentElement.getAttribute('data-theme') === 'dark' || document.documentElement.classList.contains('dark');
        });
        const darkTheme = await page.evaluate(() => document.documentElement.getAttribute('data-theme'));
        expect(darkTheme).toBe('dark');
    });

    test('theme toggle renders exactly one icon at a time in both modes', async ({ page }) => {
        await page.goto('/');
        const sunIcon = page.locator('#theme-toggle .theme-toggle__icon-sun');
        const moonIcon = page.locator('#theme-toggle .theme-toggle__icon-moon');

        const initialTheme = await page.evaluate(() => document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('light') ? 'light' : 'dark'));
        if (initialTheme === 'dark') {
            await expect(sunIcon).toBeVisible();
            await expect(moonIcon).not.toBeVisible();
        } else {
            await expect(sunIcon).not.toBeVisible();
            await expect(moonIcon).toBeVisible();
        }

        await page.locator('#theme-toggle').click();
        await page.waitForFunction(() => {
            const current = document.documentElement.getAttribute('data-theme') || (document.documentElement.classList.contains('light') ? 'light' : 'dark');
            return current !== 'dark';
        });

        await expect(sunIcon).not.toBeVisible();
        await expect(moonIcon).toBeVisible();
    });

    test('mobile menu toggles on small screens and closes on escape', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');

        const toggleBtn = page.locator('#mobile-menu-toggle');
        await expect(toggleBtn).toBeVisible();

        await toggleBtn.click();
        const mobileMenu = page.locator('#mobile-nav-menu');
        await expect(mobileMenu).toBeVisible();

        await page.keyboard.press('Escape');
        await expect(mobileMenu).not.toBeVisible();
    });

    test('primary touch targets meet accessibility size recommendation', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');

        const toggleBtn = page.locator('#mobile-menu-toggle');
        const box = await toggleBtn.boundingBox();
        expect(box).not.toBeNull();
        if (box) {
            expect(box.width).toBeGreaterThanOrEqual(44);
            expect(box.height).toBeGreaterThanOrEqual(44);
        }

        const themeBtn = page.locator('#theme-toggle');
        const themeBox = await themeBtn.boundingBox();
        expect(themeBox).not.toBeNull();
        if (themeBox) {
            expect(themeBox.width).toBeGreaterThanOrEqual(44);
            expect(themeBox.height).toBeGreaterThanOrEqual(44);
        }
    });

    test('narrow 320px mobile layout has no overlap on controls', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 600 });
        await page.goto(routePath('login'));

        const submitBtn = page.locator('button[type="submit"]');
        await expect(submitBtn).toBeVisible();
        const submitBox = await submitBtn.boundingBox();
        expect(submitBox).not.toBeNull();

        const customizerToggle = page.locator('#theme-customizer-toggle, .theme-customizer-toggle');
        if (await customizerToggle.isVisible()) {
            const toggleBox = await customizerToggle.boundingBox();
            expect(toggleBox).not.toBeNull();
            if (submitBox && toggleBox) {
                const overlaps = !(
                    submitBox.x + submitBox.width < toggleBox.x ||
                    toggleBox.x + toggleBox.width < submitBox.x ||
                    submitBox.y + submitBox.height < toggleBox.y ||
                    toggleBox.y + toggleBox.height < submitBox.y
                );
                expect(overlaps).toBe(false);
            }
        }
    });
});

test.describe('Theme Audit Visual Artifacts Capture', () => {
    test('captures reference screenshots for visual verification and artifact comparison', async ({ page }) => {
        const artifactScreenshotsDir = process.env.TEST_ARTIFACTS_DIR || path.resolve(process.cwd(), 'tests/artifacts/screenshots');

        if (!fs.existsSync(artifactScreenshotsDir)) {
            fs.mkdirSync(artifactScreenshotsDir, { recursive: true });
        }

        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'home-desktop.png'), fullPage: false });

        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'home-mobile.png'), fullPage: false });

        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.evaluate(() => {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
        });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'home-light.png'), fullPage: false });

        await page.route('**/*tailwind*', route => route.abort());
        await page.route('**/cdn.tailwindcss.com/**', route => route.abort());
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'home-without-tailwind.png'), fullPage: false });
        await page.unroute('**/*tailwind*');
        await page.unroute('**/cdn.tailwindcss.com/**');

        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(routePath('login'), { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'login-desktop.png'), fullPage: false });

        await page.goto(routePath('threads.index'), { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(artifactScreenshotsDir, 'thread-desktop.png'), fullPage: false });
    });
});
