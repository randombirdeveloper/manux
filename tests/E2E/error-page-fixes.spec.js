import { test, expect } from '@playwright/test';

test.describe('500 Error Page Maintenance Visual Parity and Features', () => {
    test('sakura canvas exists, has correct styles (z-index: 4) and active animation', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(400);

        const canvas = page.locator('#sakura-canvas');
        await expect(canvas).toBeAttached();

        const canvasInfo = await canvas.evaluate((el) => {
            const cs = window.getComputedStyle(el);
            const ctx = el.getContext('2d');
            const data = ctx.getImageData(0, 0, el.width, el.height).data;
            let hasPixels = false;
            for (let i = 0; i < data.length; i += 16) {
                if (data[i + 3] > 0) {
                    hasPixels = true;
                    break;
                }
            }
            return {
                position: cs.position,
                pointerEvents: cs.pointerEvents,
                zIndex: cs.zIndex,
                width: el.width,
                height: el.height,
                hasPixels
            };
        });

        expect(canvasInfo.position).toBe('fixed');
        expect(canvasInfo.pointerEvents).toBe('none');
        expect(canvasInfo.zIndex).toBe('4');
        expect(canvasInfo.width).toBeGreaterThan(0);
        expect(canvasInfo.height).toBeGreaterThan(0);
        expect(canvasInfo.hasPixels).toBe(true);

        const sakuraToggle = page.locator('#btn-sakura-toggle');
        if (await sakuraToggle.count() > 0) {
            await sakuraToggle.click();
            await expect(sakuraToggle).toHaveAttribute('aria-pressed', 'false');
            await sakuraToggle.click();
            await expect(sakuraToggle).toHaveAttribute('aria-pressed', 'true');
        }
    });

    test('error and trace copying triggers success feedback and hover transitions', async ({ page, context }) => {
        await context.grantPermissions(['clipboard-read', 'clipboard-write']);
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const copyBtn = page.locator('#btn-copy-error');
        await expect(copyBtn).toBeVisible();
        await copyBtn.click();

        await expect(page.locator('#copy-text')).toHaveText(/Kopyalandı|Copied|Kopiert/i);
        await expect(page.locator('#copy-icon')).toHaveClass(/fa-check/);

        const copyTraceBtn = page.locator('#btn-copy-trace');
        if (await copyTraceBtn.count() > 0) {
            await copyTraceBtn.click();
            await expect(page.locator('#copy-trace-text')).toHaveText(/Kopyalandı|Copied|Kopiert/i);
            await expect(page.locator('#copy-trace-icon')).toHaveClass(/fa-check/);
        }

        const firstCard = page.locator('[data-copyable-card]').first();
        if (await firstCard.count() > 0) {
            await firstCard.hover();
            await page.waitForTimeout(300);

            const cardIcon = firstCard.locator('.card-icon');
            const copyIcon = firstCard.locator('.card-copy-icon');

            await expect.poll(async () => {
                return await cardIcon.evaluate(el => parseFloat(window.getComputedStyle(el).opacity));
            }).toBeLessThanOrEqual(0.1);

            await expect.poll(async () => {
                return await copyIcon.evaluate(el => parseFloat(window.getComputedStyle(el).opacity));
            }).toBeGreaterThanOrEqual(0.9);

            await firstCard.click();
            await expect(firstCard).toHaveClass(/is-copied/);
        }
    });

    test('trace container toggles smoothly', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const traceToggle = page.locator('#btn-toggle-trace');
        if (await traceToggle.count() > 0) {
            const traceContainer = page.locator('#trace-container');
            await expect(traceContainer).toHaveClass(/hidden/);
            await traceToggle.click();
            await expect(traceContainer).not.toHaveClass(/hidden/);
            await traceToggle.click();
            await expect(traceContainer).toHaveClass(/hidden/);
        }
    });

    test('theme appearance modal opens, changes theme mode and accents smoothly', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#btn-open-customizer, [data-theme-customizer-toggle]').first();
        await expect(toggle).toBeVisible();
        await toggle.click();

        const panel = page.locator('#appearance-drawer, [data-theme-customizer-panel]').first();
        await expect(panel).not.toHaveClass(/hidden/);

        const accents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
        for (const accent of accents) {
            const btn = page.locator(`button[data-accent-select="${accent}"], button[data-theme-accent="${accent}"]`).first();
            await expect(btn).toBeVisible();
        }

        const emeraldBtn = page.locator('button[data-accent-select="emerald"], button[data-theme-accent="emerald"]').first();
        await emeraldBtn.click();

        const html = page.locator('html');
        await expect(html).toHaveAttribute('data-theme-accent', 'emerald');
        await expect(html).toHaveClass(/accent-emerald/);

        const lightBtn = page.locator('button[data-mode-select="light"], button[data-theme-mode="light"]').first();
        await lightBtn.click();
        await expect(html).toHaveClass(/light/);
        await expect(html).toHaveAttribute('data-theme', 'light');

        const card = page.locator('.error-card-container');
        const cardBg = await card.evaluate(el => window.getComputedStyle(el).backgroundColor);
        expect(cardBg).toMatch(/rgba?\(255,\s*255,\s*255/);

        const darkBtn = page.locator('button[data-mode-select="dark"], button[data-theme-mode="dark"]').first();
        await darkBtn.click();
        await expect(html).toHaveClass(/dark/);

        const closeBtn = page.locator('#btn-close-customizer, [data-theme-customizer-close]').first();
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
    });

    test('background mode changes and poster wall rendering with data-no-data-saver', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const wall = page.locator('#anime-bg-wall');
        await expect(wall).toBeAttached();

        const posters = page.locator('img.anime-poster-img');
        const posterCount = await posters.count();
        if (posterCount > 0) {
            const firstPoster = posters.first();
            await expect(firstPoster).toHaveAttribute('data-no-data-saver', 'true');
        }

        const toggle = page.locator('#btn-open-customizer, [data-theme-customizer-toggle]').first();
        await toggle.click();

        const solidTick = page.locator('.perf-slider-tick[data-bg-key="solid"]').first();
        if (await solidTick.count() > 0) {
            await solidTick.click();
            await expect(page.locator('html')).toHaveClass(/bg-mode-solid/);
            await expect(wall).toBeHidden();

            const scrollingTick = page.locator('.perf-slider-tick[data-bg-key="scrolling"]').first();
            await scrollingTick.click();
            await expect(page.locator('html')).toHaveClass(/bg-mode-scrolling/);
            await expect(wall).toBeVisible();
        }
    });

    test('layout geometry and watermark across desktop (1920x969, 1366x768) and mobile (390x844)', async ({ page }) => {
        const viewports = [
            { width: 1920, height: 969, isMobile: false },
            { width: 1366, height: 768, isMobile: false },
            { width: 390, height: 844, isMobile: true },
        ];

        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.goto('/test-500', { waitUntil: 'domcontentloaded' });
            await page.waitForTimeout(200);

            const card = page.locator('.error-card-container');
            await expect(card).toBeVisible();

            const cardBox = await card.boundingBox();
            expect(cardBox).not.toBeNull();

            if (!vp.isMobile) {
                expect(cardBox.width).toBeLessThanOrEqual(785);
            } else {
                expect(cardBox.width).toBeLessThanOrEqual(vp.width);
                const hasHScroll = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
                expect(hasHScroll).toBe(false);
            }

            const watermark = page.locator('.error-hero-watermark');
            if (await watermark.count() > 0) {
                const wmStyles = await watermark.evaluate((el) => {
                    const cs = window.getComputedStyle(el);
                    return {
                        position: cs.position,
                        pointerEvents: cs.pointerEvents,
                        opacity: parseFloat(cs.opacity)
                    };
                });
                expect(wmStyles.position).toBe('absolute');
                expect(wmStyles.pointerEvents).toBe('none');
                expect(wmStyles.opacity).toBeLessThanOrEqual(0.1);
            }
        }
    });
});

test.describe('403 Forbidden Error Page Maintenance Visual Parity and Features', () => {
    test('sakura canvas and poster wall exist on 403 page with correct attributes', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-403', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(400);

        const canvas = page.locator('#sakura-canvas');
        await expect(canvas).toBeAttached();

        const canvasZ = await canvas.evaluate(el => window.getComputedStyle(el).zIndex);
        expect(canvasZ).toBe('4');

        const wall = page.locator('#anime-bg-wall');
        await expect(wall).toBeAttached();

        const posters = page.locator('img.anime-poster-img');
        const posterCount = await posters.count();
        if (posterCount > 0) {
            await expect(posters.first()).toHaveAttribute('data-no-data-saver', 'true');
        }

        const watermark = page.locator('.error-hero-watermark');
        await expect(watermark).toHaveText('403');

        const badge = page.locator('.error-status-badge');
        await expect(badge).toBeVisible();
        await expect(badge).toHaveClass(/error-status-badge--danger/);

        const brandIcon = page.locator('.error-card-brand-icon i');
        await expect(brandIcon).toHaveClass(/fa-shield-halved/);
    });

    test('action buttons and back navigation work on 403 page', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-403', { waitUntil: 'domcontentloaded' });

        const homeBtn = page.locator('.error-actions-grid a.btn--primary');
        await expect(homeBtn).toBeVisible();
        await expect(homeBtn).toHaveAttribute('href', /^(https?:\/\/[^\/]+)?\/?$/);

        const categoriesBtn = page.locator('.error-actions-grid a.btn--outline').first();
        await expect(categoriesBtn).toBeVisible();

        const backBtn = page.locator('button[data-error-action="back"]');
        await expect(backBtn).toBeVisible();
        await backBtn.click();
    });

    test('theme appearance customizer operates cleanly on 403 page', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-403', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#btn-open-customizer, [data-theme-customizer-toggle]').first();
        await expect(toggle).toBeVisible();
        await toggle.click();

        const panel = page.locator('#appearance-drawer, [data-theme-customizer-panel]').first();
        await expect(panel).not.toHaveClass(/hidden/);

        const indigoBtn = page.locator('button[data-accent-select="indigo"], button[data-theme-accent="indigo"]').first();
        await indigoBtn.click();

        const html = page.locator('html');
        await expect(html).toHaveAttribute('data-theme-accent', 'indigo');
        await expect(html).toHaveClass(/accent-indigo/);

        const closeBtn = page.locator('#btn-close-customizer, [data-theme-customizer-close]').first();
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
    });

    test('403 page layout geometry and zero horizontal overflow across viewports', async ({ page }) => {
        const viewports = [
            { width: 1920, height: 969, isMobile: false },
            { width: 1366, height: 768, isMobile: false },
            { width: 390, height: 844, isMobile: true },
        ];

        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.goto('/test-403', { waitUntil: 'domcontentloaded' });
            await page.waitForTimeout(200);

            const card = page.locator('.error-card-container');
            await expect(card).toBeVisible();

            const cardBox = await card.boundingBox();
            expect(cardBox).not.toBeNull();

            if (!vp.isMobile) {
                expect(cardBox.width).toBeLessThanOrEqual(785);
            } else {
                expect(cardBox.width).toBeLessThanOrEqual(vp.width);
                const hasHScroll = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
                expect(hasHScroll).toBe(false);
            }
        }
    });
});

test.describe('404 Not Found Error Page Maintenance Visual Parity and Features', () => {
    test('sakura canvas and poster wall exist on 404 page with correct attributes', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-404', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(400);

        const canvas = page.locator('#sakura-canvas');
        await expect(canvas).toBeAttached();

        const canvasZ = await canvas.evaluate(el => window.getComputedStyle(el).zIndex);
        expect(canvasZ).toBe('4');

        const wall = page.locator('#anime-bg-wall');
        await expect(wall).toBeAttached();

        const watermark = page.locator('.error-hero-watermark');
        await expect(watermark).toHaveText('404');

        const badge = page.locator('.error-status-badge');
        await expect(badge).toBeVisible();
        await expect(badge).toHaveClass(/error-status-badge--warning/);

        const brandIcon = page.locator('.error-card-brand-icon i');
        await expect(brandIcon).toHaveClass(/fa-magnifying-glass/);
    });

    test('search form and navigation grid are interactive on 404 page', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-404', { waitUntil: 'domcontentloaded' });

        const searchForm = page.locator('.notfound-search-form');
        await expect(searchForm).toBeVisible();

        const searchInput = page.locator('.notfound-search-input');
        await expect(searchInput).toBeVisible();
        await expect(searchInput).toHaveAttribute('name', 'q');
        await searchInput.fill('anime');

        const searchBtn = page.locator('.notfound-search-btn');
        await expect(searchBtn).toBeVisible();

        const navCards = page.locator('.notfound-nav-card');
        await expect(navCards).toHaveCount(3);

        const backCard = page.locator('button.notfound-nav-card[data-error-action="back"]');
        await expect(backCard).toBeVisible();
        await backCard.click();
    });

    test('theme appearance customizer operates cleanly on 404 page', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-404', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('#btn-open-customizer, [data-theme-customizer-toggle]').first();
        await expect(toggle).toBeVisible();
        await toggle.click();

        const panel = page.locator('#appearance-drawer, [data-theme-customizer-panel]').first();
        await expect(panel).not.toHaveClass(/hidden/);

        const oceanBtn = page.locator('button[data-mode-select="ocean"], button[data-theme-mode="ocean"]').first();
        await oceanBtn.click();

        const html = page.locator('html');
        await expect(html).toHaveAttribute('data-theme', 'ocean');
        await expect(html).toHaveClass(/mode-ocean/);

        const closeBtn = page.locator('#btn-close-customizer, [data-theme-customizer-close]').first();
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);
    });

    test('404 page layout geometry and zero horizontal overflow across viewports', async ({ page }) => {
        const viewports = [
            { width: 1920, height: 969, isMobile: false },
            { width: 1366, height: 768, isMobile: false },
            { width: 390, height: 844, isMobile: true },
        ];

        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.goto('/test-404', { waitUntil: 'domcontentloaded' });
            await page.waitForTimeout(200);

            const card = page.locator('.error-card-container');
            await expect(card).toBeVisible();

            const cardBox = await card.boundingBox();
            expect(cardBox).not.toBeNull();

            if (!vp.isMobile) {
                expect(cardBox.width).toBeLessThanOrEqual(785);
            } else {
                expect(cardBox.width).toBeLessThanOrEqual(vp.width);
                const hasHScroll = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
                expect(hasHScroll).toBe(false);
            }
        }
    });
});

test.describe('Admin 404 Error Page Preservation', () => {
    test('admin 404 preserves dedicated admin layout and quick links without anime poster wall', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        const response = await page.goto('/admin/non-existent-page-for-test-404', { waitUntil: 'domcontentloaded' });
        expect(response.status()).toBe(404);

        const animeWall = page.locator('#anime-bg-wall');
        await expect(animeWall).toHaveCount(0);

        const sakuraCanvas = page.locator('#sakura-canvas');
        await expect(sakuraCanvas).toHaveCount(0);

        const adminHeader = page.locator('body.bg-dark-bg');
        await expect(adminHeader).toBeVisible();

        const quickLinks = page.locator('a[href*="/admin/"]');
        expect(await quickLinks.count()).toBeGreaterThanOrEqual(1);
    });
});
