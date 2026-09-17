import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import { routePath } from '../helpers/routes.js';

test.describe('Discussion Index Page Flow and Layout', () => {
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

    test('renders full-width spacious panel with toolbar, single/double view switcher, and preserves preference', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(routePath('threads.index'));

        const breadcrumb = page.locator('.breadcrumb-bar');
        await expect(breadcrumb).toBeVisible();
        const homeLink = breadcrumb.locator('.breadcrumb-item a').first();
        await expect(homeLink).toBeVisible();
        await expect(homeLink.locator('.breadcrumb-item__icon')).toBeVisible();

        const activeItem = breadcrumb.locator('.breadcrumb-item--active');
        await expect(activeItem).toBeVisible();
        await expect(activeItem).toHaveAttribute('aria-current', 'page');

        const breadcrumbCardLeft = await page.locator('.breadcrumb-bar').evaluate(el => Math.round(el.getBoundingClientRect().left));
        const headerCardLeft = await page.locator('.discussion-header').evaluate(el => Math.round(el.getBoundingClientRect().left));
        const toolbarLeft = await page.locator('.threads-toolbar').evaluate(el => Math.round(el.getBoundingClientRect().left));
        const panelLeft = await page.locator('.discussion-panel').evaluate(el => Math.round(el.getBoundingClientRect().left));

        expect(Math.abs(breadcrumbCardLeft - headerCardLeft)).toBeLessThanOrEqual(1);
        expect(Math.abs(headerCardLeft - toolbarLeft)).toBeLessThanOrEqual(1);
        expect(Math.abs(toolbarLeft - panelLeft)).toBeLessThanOrEqual(1);

        const newTopicBtn = page.locator('.discussion-header__btn');
        await expect(newTopicBtn).toBeVisible();
        const btnHeight = await newTopicBtn.evaluate(el => el.getBoundingClientRect().height);
        expect(btnHeight).toBeGreaterThanOrEqual(44);

        await expect(page.locator('.discussion-header__title')).toBeVisible();
        await expect(page.locator('.discussion-header__count')).toBeVisible();
        await expect(page.locator('.discussion-header__right a')).toBeVisible();

        await expect(page.locator('.threads-toolbar')).toBeVisible();
        await expect(page.locator('.threads-search-input')).toBeVisible();
        await expect(page.locator('select[name="sort"]')).toBeVisible();
        await expect(page.locator('select[name="status"]')).toBeVisible();

        const switcher = page.locator('.threads-view-mode-switcher');
        await expect(switcher).toBeVisible();

        const singleBtn = page.locator('[data-threads-view="single"]');
        const doubleBtn = page.locator('[data-threads-view="double"]');
        await expect(singleBtn).toBeVisible();
        await expect(doubleBtn).toBeVisible();

        const panel = page.locator('[data-threads-list]');
        await expect(panel).toBeVisible();
        await expect(panel).toHaveClass(/threads-panel--single/);

        const rows = page.locator('.discussion-row');
        if (await rows.count() > 0) {
            const firstRow = rows.first();
            await expect(firstRow.locator('.discussion-row__avatar, .avatar-fallback')).toBeVisible();
            await expect(firstRow.locator('.discussion-row__title a')).toBeVisible();
            await expect(firstRow.locator('.discussion-row__meta')).toBeVisible();
            await expect(firstRow.locator('.discussion-row__stats')).toBeVisible();
            await expect(firstRow.locator('.discussion-row__last-post')).toBeVisible();
        }

        await page.screenshot({ path: 'tests/artifacts/threads_desktop_single.png', fullPage: true });

        await doubleBtn.click();
        await expect(panel).toHaveClass(/threads-panel--double/);
        await expect(doubleBtn).toHaveAttribute('aria-pressed', 'true');
        await expect(singleBtn).toHaveAttribute('aria-pressed', 'false');

        const storedMode = await page.evaluate(() => localStorage.getItem('threads_view_mode'));
        expect(storedMode).toBe('double');

        await page.screenshot({ path: 'tests/artifacts/threads_desktop_double.png', fullPage: true });

        await page.reload();
        await expect(page.locator('[data-threads-list]')).toHaveClass(/threads-panel--double/);
        await expect(page.locator('[data-threads-view="double"]')).toHaveAttribute('aria-pressed', 'true');

        await page.locator('[data-threads-view="single"]').click();
        await expect(page.locator('[data-threads-list]')).toHaveClass(/threads-panel--single/);
        const restoredMode = await page.evaluate(() => localStorage.getItem('threads_view_mode'));
        expect(restoredMode).toBe('single');
    });

    test('verifies responsive behavior, mobile filter toggle, and zero horizontal scroll across breakpoints', async ({ page }) => {
        const viewports = [
            { width: 320, height: 640 },
            { width: 390, height: 844 },
            { width: 587, height: 800 },
            { width: 768, height: 1024 },
            { width: 1024, height: 768 },
            { width: 1440, height: 900 },
            { width: 1920, height: 1080 },
        ];

        for (const vp of viewports) {
            await page.setViewportSize(vp);
            await page.goto(routePath('threads.index'));

            const hasOverflow = await page.evaluate(() => {
                return document.documentElement.scrollWidth > document.documentElement.clientWidth;
            });
            expect(hasOverflow).toBe(false);

            if (vp.width < 1024) {
                await expect(page.locator('.threads-view-mode-switcher')).toBeHidden();
                const filterToggle = page.locator('[data-threads-filter-toggle]');
                await expect(filterToggle).toBeVisible();

                const filters = page.locator('[data-threads-filters]');
                await expect(filters).toBeHidden();

                await filterToggle.click();
                await expect(filters).toBeVisible();
                await expect(filterToggle).toHaveAttribute('aria-expanded', 'true');

                await filterToggle.click();
                await expect(filters).toBeHidden();
                await expect(filterToggle).toHaveAttribute('aria-expanded', 'false');

                if (vp.width === 390) {
                    await page.screenshot({ path: 'tests/artifacts/threads_mobile.png', fullPage: true });
                }
            } else {
                await expect(page.locator('.threads-view-mode-switcher')).toBeVisible();
                await expect(page.locator('[data-threads-filters]')).toBeVisible();
            }
        }
    });
});
