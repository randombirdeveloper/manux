import { test, expect } from '@playwright/test';
import fs from 'node:fs';

test.describe('Thread Detail Page Layout and Interactions', () => {
    test.beforeEach(async () => {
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
        expect(Math.round(avatarWidth)).toBeCloseTo(56, -1);

        const replyWrapper = page.locator('#reply-editor');
        await expect(replyWrapper).toBeVisible();
        const guestAlert = replyWrapper.locator('.status-card--info');
        await expect(guestAlert).toBeVisible();

        await page.screenshot({ path: 'tests/artifacts/thread-detail-desktop-open.png', fullPage: false });
    });

    test('renders locked thread with a status badge and lock notice', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/threads/3');

        const titleCard = page.locator('.thread-header-card');
        await expect(titleCard).toBeVisible();

        const lockedAlerts = page.locator('.thread-locked-notice');
        expect(await lockedAlerts.count()).toBe(1);
        await expect(lockedAlerts.first()).toBeVisible();

        const replyWrapper = page.locator('#reply-editor');
        await expect(replyWrapper).toBeVisible();
        await expect(replyWrapper.locator('i.fa-lock')).toBeVisible();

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

    test('renders postbit components with orientation support and actions', async ({ page }) => {
        await page.goto('/threads/1');
        const postbit = page.locator('article.postbit').first();
        await expect(postbit).toBeVisible();

        const hasHorizontalOrVertical = await postbit.evaluate((el) => {
            return el.classList.contains('postbit--horizontal') || el.classList.contains('postbit--vertical');
        });
        expect(hasHorizontalOrVertical).toBe(true);

        const quoteBtn = page.locator('button[data-action="quote"]').first();
        await expect(quoteBtn).toBeVisible();
        await expect(quoteBtn).toHaveAttribute('data-action', 'quote');

        const reactionBtn = page.locator('button.reaction-btn').first();
        await expect(reactionBtn).toBeVisible();
    });
});
