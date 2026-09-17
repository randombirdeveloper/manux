import { test, expect } from '@playwright/test';

test.describe('500 Error Page Copy and Particles Verification', () => {
    test('particles canvas exists, has correct styles and active animation', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(300);

        const canvas = page.locator('#particles-canvas');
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
        expect(canvasInfo.zIndex).toBe('0');
        expect(canvasInfo.width).toBeGreaterThan(0);
        expect(canvasInfo.height).toBeGreaterThan(0);
        expect(canvasInfo.hasPixels).toBe(true);
    });

    test('error and trace copying triggers success feedback', async ({ page, context }) => {
        await context.grantPermissions(['clipboard-read', 'clipboard-write']);
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const copyBtn = page.locator('#btn-copy-error');
        await expect(copyBtn).toBeVisible();
        await copyBtn.click();

        await expect(page.locator('#copy-text')).toHaveText(/Kopyalandı|Copied|Kopiert/i);
        await expect(page.locator('#copy-icon')).toHaveClass(/fa-check/);

        const btnLayout = await copyBtn.evaluate((el) => {
            const cs = window.getComputedStyle(el);
            const iconEl = el.querySelector('#copy-icon');
            const textEl = el.querySelector('#copy-text');
            const iconRect = iconEl ? iconEl.getBoundingClientRect() : null;
            const textRect = textEl ? textEl.getBoundingClientRect() : null;
            return {
                gap: parseFloat(cs.gap) || 0,
                distance: (textRect && iconRect) ? (textRect.left - iconRect.right) : 0
            };
        });
        expect(btnLayout.gap).toBeLessThanOrEqual(6);
        expect(btnLayout.distance).toBeLessThanOrEqual(8);

        const copyTraceBtn = page.locator('#btn-copy-trace');
        if (await copyTraceBtn.count() > 0) {
            await copyTraceBtn.click();
            await expect(page.locator('#copy-trace-text')).toHaveText(/Kopyalandı|Copied|Kopiert/i);
            await expect(page.locator('#copy-trace-icon')).toHaveClass(/fa-check/);
        }

        const firstCard = page.locator('[data-copyable-card]').first();
        if (await firstCard.count() > 0) {
            await firstCard.hover();
            await page.waitForTimeout(250);

            const hoverOpacities = await firstCard.evaluate((el) => {
                const cardIcon = el.querySelector('.card-icon');
                const copyIcon = el.querySelector('.card-copy-icon');
                return {
                    cardIconOpacity: cardIcon ? parseFloat(window.getComputedStyle(cardIcon).opacity) : 1,
                    copyIconOpacity: copyIcon ? parseFloat(window.getComputedStyle(copyIcon).opacity) : 0
                };
            });
            expect(hoverOpacities.cardIconOpacity).toBe(0);
            expect(hoverOpacities.copyIconOpacity).toBe(1);

            await firstCard.click();
            await expect(firstCard).toHaveClass(/is-copied/);
        }
    });

    test('theme customizer opens, switches accent and closes cleanly without interfering with document events', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('[data-theme-customizer-toggle]');
        await expect(toggle).toBeVisible();
        await toggle.click();

        const panel = page.locator('[data-theme-customizer-panel]');
        await expect(panel).not.toHaveClass(/hidden/);

        const emeraldBtn = page.locator('button[data-theme-accent="emerald"]');
        await emeraldBtn.click();

        const html = page.locator('html');
        await expect(html).toHaveAttribute('data-theme-accent', 'emerald');
        await expect(html).toHaveClass(/accent-emerald/);

        const closeBtn = page.locator('[data-theme-customizer-close]');
        await closeBtn.click();
        await expect(panel).toHaveClass(/hidden/);

        const copyBtn = page.locator('#btn-copy-error');
        await copyBtn.click();
        await expect(page.locator('#copy-text')).toHaveText(/Kopyalandı|Copied|Kopiert/i);
    });

    test('theme customizer renders all accent color swatches visibly and switches to light mode smoothly', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/test-500', { waitUntil: 'domcontentloaded' });

        const toggle = page.locator('[data-theme-customizer-toggle]');
        await toggle.click();

        const panel = page.locator('[data-theme-customizer-panel]');
        await expect(panel).toBeVisible();

        const accents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
        for (const accent of accents) {
            const btn = page.locator(`button[data-theme-accent="${accent}"]`);
            await expect(btn).toBeVisible();
            const bg = await btn.evaluate(el => window.getComputedStyle(el).backgroundColor);
            expect(bg).not.toBe('rgba(0, 0, 0, 0)');
            expect(bg).not.toBe('transparent');
        }

        const lightBtn = page.locator('button[data-theme-mode="light"]');
        await lightBtn.click();
        await expect(page.locator('html')).toHaveClass(/light/);
        await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');

        const card = page.locator('.error-card-container');
        const cardBg = await card.evaluate(el => window.getComputedStyle(el).backgroundColor);
        expect(cardBg).toMatch(/rgba?\(255,\s*255,\s*255/);

        const darkBtn = page.locator('button[data-theme-mode="dark"]');
        await darkBtn.click();
        await expect(page.locator('html')).toHaveClass(/dark/);
    });
});
