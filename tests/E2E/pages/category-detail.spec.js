import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import { routePath } from '../helpers/routes.js';

test.describe('Category Detail Page Flow and Layout', () => {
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

    test('renders compact breadcrumb, category header, full-width search with clear/validation, and collapsible cards', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto(routePath('categories.show', { slug: 'announcements' }));

        const breadcrumb = page.locator('.breadcrumb-bar');
        await expect(breadcrumb).toBeVisible();

        const breadcrumbBox = await breadcrumb.boundingBox();
        expect(breadcrumbBox).not.toBeNull();

        const homeLink = breadcrumb.locator('.breadcrumb-item a').first();
        await expect(homeLink).toBeVisible();
        await expect(homeLink.locator('.breadcrumb-item__icon')).toBeVisible();

        const activeBreadcrumb = breadcrumb.locator('.breadcrumb-item--active');
        await expect(activeBreadcrumb).toBeVisible();
        await expect(activeBreadcrumb).toHaveAttribute('aria-current', 'page');

        const headerCard = page.locator('.category-header-card');
        await expect(headerCard).toBeVisible();

        const searchCard = page.locator('.search-card');
        await expect(searchCard).toBeVisible();

        const breadcrumbLeft = await breadcrumb.evaluate(el => Math.round(el.getBoundingClientRect().left));
        const headerLeft = await headerCard.evaluate(el => Math.round(el.getBoundingClientRect().left));
        const searchLeft = await searchCard.evaluate(el => Math.round(el.getBoundingClientRect().left));

        expect(Math.abs(breadcrumbLeft - headerLeft)).toBeLessThanOrEqual(1);
        expect(Math.abs(headerLeft - searchLeft)).toBeLessThanOrEqual(1);

        const iconBox = page.locator('.category-header__icon-box');
        await expect(iconBox).toBeVisible();
        const iconBoxSize = await iconBox.evaluate(el => {
            const rect = el.getBoundingClientRect();
            return { width: Math.round(rect.width), height: Math.round(rect.height) };
        });
        expect(iconBoxSize.width).toBe(44);
        expect(iconBoxSize.height).toBe(44);

        await expect(page.locator('.category-header__title')).toBeVisible();
        const newTopicBtn = page.locator('.category-header__action');
        if (await newTopicBtn.count() > 0) {
            await expect(newTopicBtn).toBeVisible();
            const btnHeight = await newTopicBtn.evaluate(el => el.getBoundingClientRect().height);
            expect(btnHeight).toBeGreaterThanOrEqual(44);
        }

        const searchInput = page.locator('.search-card__input');
        const searchBtn = page.locator('.search-card__btn');
        await expect(searchInput).toBeVisible();
        await expect(searchBtn).toBeVisible();

        const inputHeight = await searchInput.evaluate(el => Math.round(el.getBoundingClientRect().height));
        const searchBtnHeight = await searchBtn.evaluate(el => Math.round(el.getBoundingClientRect().height));
        const fontSize = await searchInput.evaluate(el => window.getComputedStyle(el).fontSize);

        expect(inputHeight).toBe(48);
        expect(searchBtnHeight).toBe(48);
        expect(fontSize).toBe('16px');

        const clearBtn = page.locator('.search-card__clear-btn');
        await expect(clearBtn).toBeHidden();

        await searchInput.fill('Playwright test query');
        await expect(clearBtn).toBeVisible();

        await clearBtn.click();
        await expect(searchInput).toHaveValue('');
        await expect(clearBtn).toBeHidden();
        await expect(searchInput).toBeFocused();

        await searchBtn.click();
        await expect(searchInput).toHaveAttribute('aria-invalid', 'true');
        await expect(searchInput).toBeFocused();
        await expect(page).toHaveURL(/\/category\/announcements/);

        const toastPopup = page.locator('.swal2-popup, .swal2-toast');
        if (await toastPopup.count() > 0) {
            await expect(toastPopup.first()).toBeVisible();
        }

        const inlineErrors = page.locator('.search-card__controls .form-inline-error');
        await expect(inlineErrors).toHaveCount(0);

        const collapseButtons = page.locator('[data-collapse-storage]');
        const collapseCount = await collapseButtons.count();
        expect(collapseCount).toBeGreaterThan(0);

        const firstCollapseBtn = collapseButtons.first();
        const storageKey = await firstCollapseBtn.getAttribute('data-collapse-storage');
        const targetSelector = await firstCollapseBtn.getAttribute('data-collapse-target');
        expect(storageKey).toBeTruthy();
        expect(targetSelector).toBeTruthy();

        const targetPanel = page.locator(targetSelector);
        await expect(targetPanel).toBeVisible();
        await expect(firstCollapseBtn).toHaveAttribute('aria-expanded', 'true');

        await firstCollapseBtn.click();
        await expect(targetPanel).toBeHidden();
        await expect(firstCollapseBtn).toHaveAttribute('aria-expanded', 'false');
        const expandLabel = await firstCollapseBtn.getAttribute('aria-label');
        expect(expandLabel).toBeTruthy();

        const isCollapsedClassPresent = await firstCollapseBtn.evaluate(el => {
            const card = el.closest('.panel, .forum-card');
            return card ? card.classList.contains('panel--collapsed') : false;
        });
        expect(isCollapsedClassPresent).toBe(true);

        const storedState = await page.evaluate((key) => localStorage.getItem(key), storageKey);
        expect(storedState).toBe('collapsed');

        await page.screenshot({ path: 'tests/artifacts/category_desktop.png', fullPage: true });

        await page.reload();
        await expect(page.locator(targetSelector)).toBeHidden();
        await expect(page.locator(`[data-collapse-storage="${storageKey}"]`)).toHaveAttribute('aria-expanded', 'false');

        await page.locator(`[data-collapse-storage="${storageKey}"]`).click();
        await expect(page.locator(targetSelector)).toBeVisible();
        await expect(page.locator(`[data-collapse-storage="${storageKey}"]`)).toHaveAttribute('aria-expanded', 'true');
        const restoredState = await page.evaluate((key) => localStorage.getItem(key), storageKey);
        expect(restoredState).toBe('expanded');
    });

    test('verifies responsive behavior, 480px search button drop, and zero horizontal scroll across breakpoints', async ({ page }) => {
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
            await page.goto(routePath('categories.show', { slug: 'announcements' }));

            const hasOverflow = await page.evaluate(() => {
                return document.documentElement.scrollWidth > document.documentElement.clientWidth;
            });
            expect(hasOverflow).toBe(false);

            if (vp.width <= 480) {
                const searchInput = page.locator('.search-card__input');
                const searchBtn = page.locator('.search-card__btn');
                const inputRect = await searchInput.evaluate(el => el.getBoundingClientRect());
                const btnRect = await searchBtn.evaluate(el => el.getBoundingClientRect());

                expect(btnRect.top).toBeGreaterThanOrEqual(inputRect.bottom - 1);
                const controlsWidth = await page.locator('.search-card__controls').evaluate(el => Math.round(el.getBoundingClientRect().width));
                expect(Math.abs(Math.round(btnRect.width) - controlsWidth)).toBeLessThanOrEqual(2);

                if (vp.width === 390) {
                    await page.screenshot({ path: 'tests/artifacts/category_mobile.png', fullPage: true });
                }
            }
        }
    });
});
