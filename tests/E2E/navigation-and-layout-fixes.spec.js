import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('Navigation and Layout Fixes Verification', () => {
    test('overview links have hx-boost="false"', async ({ page }) => {
        await page.goto(routePath('forum.index'), { waitUntil: 'domcontentloaded' });

        const overviewSection = page.locator('.overview-shell');
        await expect(overviewSection.first()).toBeVisible();

        const overviewLinks = overviewSection.locator('a[hx-boost="false"]');
        const linkCount = await overviewLinks.count();
        expect(linkCount).toBeGreaterThanOrEqual(1);

        const newTopicBtn = overviewSection.locator('.overview-new-topic-btn');
        if (await newTopicBtn.count() > 0) {
            await expect(newTopicBtn).toHaveAttribute('hx-boost', 'false');
        }

        const topicLinks = overviewSection.locator('.overview-item__title a');
        if (await topicLinks.count() > 0) {
            await expect(topicLinks.first()).toHaveAttribute('hx-boost', 'false');
        }
    });

    test('statistics grid has display grid and full width layout', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const statsSection = page.locator('.site-statistics-section');
        if (await statsSection.count() > 0) {
            await expect(statsSection.first()).toBeVisible();

            const statsGrid = statsSection.locator('.statistics-grid').first();
            await expect(statsGrid).toBeVisible();

            const display = await statsGrid.evaluate(el => window.getComputedStyle(el).display);
            expect(display).toBe('grid');

            const gridTemplate = await statsGrid.evaluate(el => window.getComputedStyle(el).gridTemplateColumns);
            expect(gridTemplate.split(' ').length).toBe(4);
        }
    });

    test('user dropdown in header has hx-boost="false"', async ({ page }) => {
        await page.goto(routePath('login'), { waitUntil: 'domcontentloaded' });

        const userDropdown = page.locator('.dropdown-menu[aria-labelledby="user-menu-button"]');
        if (await userDropdown.count() > 0) {
            await expect(userDropdown.first()).toHaveAttribute('hx-boost', 'false');
            const dropdownItems = userDropdown.locator('a.dropdown-item');
            const count = await dropdownItems.count();
            for (let i = 0; i < count; i++) {
                await expect(dropdownItems.nth(i)).toHaveAttribute('hx-boost', 'false');
            }
        }
    });

    test('header nav links stay single line with nowrap and balanced zones', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const headerNav = page.locator('.site-header__nav');
        await expect(headerNav).toBeVisible();

        const navLinks = headerNav.locator('.site-header__nav-link');
        const linkCount = await navLinks.count();
        expect(linkCount).toBeGreaterThanOrEqual(1);

        for (let i = 0; i < linkCount; i++) {
            const link = navLinks.nth(i);
            const whiteSpace = await link.evaluate(el => window.getComputedStyle(el).whiteSpace);
            expect(whiteSpace).toBe('nowrap');
        }

        const miniHeaderItems = page.locator('.mini-header__item');
        const miniCount = await miniHeaderItems.count();
        for (let i = 0; i < miniCount; i++) {
            const item = miniHeaderItems.nth(i);
            const whiteSpace = await item.evaluate(el => window.getComputedStyle(el).whiteSpace);
            expect(whiteSpace).toBe('nowrap');
        }
    });

    test('overview tabs track has arrows contract and arrow click does not switch tab', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const overviewSection = page.locator('.overview-shell');
        await expect(overviewSection.first()).toBeVisible();

        const track = overviewSection.locator('[data-overview-track]');
        await expect(track).toBeVisible();

        const prevBtn = track.locator('[data-overview-nav="prev"]');
        const nextBtn = track.locator('[data-overview-nav="next"]');
        await expect(prevBtn).toHaveCount(1);
        await expect(nextBtn).toHaveCount(1);

        const tabs = track.locator('[role="tab"]');
        const tabCount = await tabs.count();
        expect(tabCount).toBeGreaterThanOrEqual(1);

        for (let i = 0; i < tabCount; i++) {
            const tab = tabs.nth(i);
            await expect(tab).toHaveAttribute('data-tab-key');
        }

        const activeTab = track.locator('[role="tab"][aria-selected="true"]');
        await expect(activeTab).toHaveCount(1);
        const activeKey = await activeTab.getAttribute('data-tab-key');

        const isNextVisible = await nextBtn.isVisible();
        const isNextDisabled = await nextBtn.isDisabled();
        if (isNextVisible && !isNextDisabled) {
            await nextBtn.click();
            const afterClickActive = track.locator('[role="tab"][aria-selected="true"]');
            expect(await afterClickActive.getAttribute('data-tab-key')).toBe(activeKey);
        }
    });
});
