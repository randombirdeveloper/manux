import { test, expect } from '@playwright/test';
import { routePath } from '../helpers/routes.js';

test.describe('Category Archive Filter & Search Toolbar E2E', () => {
    test('filters categories, handles search & clear, survives navigation, with zero CSP errors', async ({ page }) => {
        const consoleErrors = [];

        page.on('console', msg => {
            if (msg.type() === 'error') {
                consoleErrors.push(msg.text());
            }
        });

        page.on('pageerror', err => {
            consoleErrors.push(err.message);
        });

        await page.goto(routePath('categories.index'));
        await expect(page.locator('main.site-main, main')).toBeVisible();

        const pageContent = await page.content();
        expect(pageContent).not.toContain('initCatFilter');

        const widget = page.locator('[data-category-filter-root]').first();
        await expect(widget).toBeVisible();

        const allPill = widget.locator('[data-cat-filter="all"]');
        const commPill = widget.locator('[data-cat-filter="community"]');
        const techPill = widget.locator('[data-cat-filter="technology"]');
        const animePill = widget.locator('[data-cat-filter="anime"]');
        const searchInput = widget.locator('[data-category-filter-search]');
        const clearBtn = widget.locator('[data-category-filter-clear]');

        if (await allPill.count() > 0) {

            await expect(allPill).toHaveAttribute('aria-pressed', 'true');
            await expect(commPill).toHaveAttribute('aria-pressed', 'false');

            await commPill.click();
            await expect(commPill).toHaveAttribute('aria-pressed', 'true');
            await expect(allPill).toHaveAttribute('aria-pressed', 'false');

            const techGroup = widget.locator('.category-group[data-category-group="technology"], .category-group[data-category-group="gaming"]');
            if (await techGroup.count() > 0) {
                await expect(techGroup.first()).toBeHidden();
            }

            await techPill.click();
            await expect(techPill).toHaveAttribute('aria-pressed', 'true');
            await expect(commPill).toHaveAttribute('aria-pressed', 'false');

            const commGroup = widget.locator('.category-group[data-category-group="community"], .category-group[data-category-group="daily"], .category-group[data-category-group="culture"]');
            if (await commGroup.count() > 0) {
                await expect(commGroup.first()).toBeHidden();
            }

            await animePill.click();
            await expect(animePill).toHaveAttribute('aria-pressed', 'true');

            await allPill.click();
            await expect(allPill).toHaveAttribute('aria-pressed', 'true');
            if (await commGroup.count() > 0) {
                await expect(commGroup.first()).toBeVisible();
            }

            if (await searchInput.count() > 0) {
                await expect(clearBtn).toBeHidden();
                await searchInput.fill('Genel');
                await expect(clearBtn).toBeVisible();

                await clearBtn.click();
                await expect(searchInput).toHaveValue('');
                await expect(clearBtn).toBeHidden();
            }

            await page.goto('/');
            await page.goBack();
            await expect(widget).toBeVisible();

            await commPill.click();
            await expect(commPill).toHaveAttribute('aria-pressed', 'true');
            await allPill.click();
            await expect(allPill).toHaveAttribute('aria-pressed', 'true');
        }

        const filteredCspErrors = consoleErrors.filter(err =>
            err.toLowerCase().includes('content security policy') ||
            err.toLowerCase().includes('csp') ||
            err.toLowerCase().includes('violates the following')
        );
        expect(filteredCspErrors).toEqual([]);
    });
});
