import { test, expect } from '@playwright/test';
import fs from 'node:fs';

test.describe('Thread Detail Page Layout and Interactions', () => {
    test.beforeEach(async () => {
        if (fs.existsSync('storage/cache')) {
            const files = fs.readdirSync('storage/cache');
            for (const f of files) {
                if (f.endsWith('.cache')) {
                    fs.unlinkSync(`storage/cache/${f}`);
                }
            }
        }
        fs.mkdirSync('tests/artifacts', { recursive: true });
    });

    test('renders desktop single-column layout with 176px postbit author, badges, search toolbar, and guest reply notice', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/threads/1');

        const breadcrumb = page.locator('.breadcrumb-bar');
        await expect(breadcrumb).toBeVisible();

        const titleCard = page.locator('.thread-header-card');
        await expect(titleCard).toBeVisible();

        const h1 = titleCard.locator('h1');
        await expect(h1).toBeVisible();
        const h1FontSize = await h1.evaluate(el => window.getComputedStyle(el).fontSize);
        expect(parseFloat(h1FontSize)).toBeGreaterThanOrEqual(24);

        const shareBtn = page.locator('[data-action="share"]');
        await expect(shareBtn).toBeVisible();

        const searchToolbar = page.locator('.thread-toolbar');
        await expect(searchToolbar).toBeVisible();
        const searchInput = searchToolbar.locator('input[type="search"]');
        await expect(searchInput).toBeVisible();

        const posts = page.locator('.postbit');
        const count = await posts.count();
        expect(count).toBeGreaterThan(0);

        const firstPost = posts.first();
        const authorCol = firstPost.locator('.postbit__user');
        await expect(authorCol).toBeVisible();

        const authorColWidth = await authorCol.evaluate(el => el.getBoundingClientRect().width);
        expect(Math.round(authorColWidth)).toBeCloseTo(176, -1);

        const avatar = authorCol.locator('.postbit__avatar-wrap');
        await expect(avatar).toBeVisible();
        const avatarWidth = await avatar.evaluate(el => el.getBoundingClientRect().width);
        expect(Math.round(avatarWidth)).toBeCloseTo(64, -1);

        const replyWrapper = page.locator('#reply-editor');
        await expect(replyWrapper).toBeVisible();
        const guestAlert = replyWrapper.locator('.status-card--info');
        await expect(guestAlert).toBeVisible();

        await page.screenshot({ path: 'tests/artifacts/thread-detail-desktop-open.png', fullPage: false });
    });

    test('renders locked thread with persistent banner and compact bottom notification', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/threads/3');

        const titleCard = page.locator('.thread-header-card');
        await expect(titleCard).toBeVisible();

        const lockedAlert = page.locator('.status-card--warning').first();
        await expect(lockedAlert).toBeVisible();

        const replyWrapper = page.locator('#reply-editor');
        await expect(replyWrapper).toBeVisible();
        const compactAlert = replyWrapper.locator('.status-card--compact');
        await expect(compactAlert).toBeVisible();

        const replyForm = page.locator('#reply-form');
        expect(await replyForm.count()).toBe(0);

        await page.screenshot({ path: 'tests/artifacts/thread-detail-desktop-locked.png', fullPage: false });
    });

    test('renders mobile responsive layout with horizontal author and accessible controls', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/threads/1');

        const titleCard = page.locator('.thread-header-card');
        await expect(titleCard).toBeVisible();

        const h1 = titleCard.locator('h1');
        await expect(h1).toBeVisible();

        const searchToolbar = page.locator('.thread-toolbar');
        await expect(searchToolbar).toBeVisible();

        const posts = page.locator('.postbit');
        const firstPost = posts.first();
        await expect(firstPost).toBeVisible();

        const avatar = firstPost.locator('.postbit__avatar-wrap');
        await expect(avatar).toBeVisible();
        const avatarWidth = await avatar.evaluate(el => el.getBoundingClientRect().width);
        expect(Math.round(avatarWidth)).toBeLessThanOrEqual(52);

        const actions = firstPost.locator('.postbit__actions-bar');
        if (await actions.count() > 0) {
            const actionBtns = actions.locator('button, a');
            const btnCount = await actionBtns.count();
            for (let i = 0; i < btnCount; i++) {
                const btn = actionBtns.nth(i);
                if (await btn.isVisible()) {
                    const box = await btn.evaluate(el => {
                        const r = el.getBoundingClientRect();
                        return { w: r.width, h: r.height };
                    });
                    expect(box.h).toBeGreaterThanOrEqual(30);
                }
            }
        }

        await page.screenshot({ path: 'tests/artifacts/thread-detail-mobile.png', fullPage: false });
    });
});
