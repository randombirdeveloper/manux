import { test, expect } from '@playwright/test';

test.describe('Thread View Flow', () => {
    test('renders postbit components with orientation support', async ({ page }) => {
        await page.goto('/threads/1');
        await expect(page.locator('article.postbit').first()).toBeVisible();

        const postbit = page.locator('article.postbit').first();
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
