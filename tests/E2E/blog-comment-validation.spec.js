import { test, expect } from '@playwright/test';
import { routePath } from './helpers/routes.js';

test.describe('Blog Comments Inline Status Card Validation', () => {
    test('validates required fields inline without browser native bubble or unhandled network failure', async ({ page }) => {
        await page.goto('/blog', { waitUntil: 'domcontentloaded' });

        const firstArticle = page.locator('.blog-card__title a, .blog-post-card a, article a').first();
        if (await firstArticle.count() === 0) return;

        await firstArticle.click();
        await page.waitForLoadState('domcontentloaded');

        const commentForm = page.locator('[data-blog-comment-form="true"]');
        if (await commentForm.count() === 0) return;

        let requestsSent = 0;
        page.on('request', req => {
            if (req.url().includes('/comments') && req.method() === 'POST') {
                requestsSent++;
            }
        });

        const submitBtn = commentForm.locator('button[type="submit"]');
        await submitBtn.click();

        expect(requestsSent).toBe(0);

        const errorCards = commentForm.locator('.blog-comment-field-error:not(.hidden)');
        expect(await errorCards.count()).toBeGreaterThan(0);

        const firstErrorCard = errorCards.first();
        await expect(firstErrorCard).toBeVisible();

        const contentInput = commentForm.locator('#comment-content');
        if (await contentInput.count() > 0) {
            await contentInput.fill('Valid comment content testing');
            const contentErr = commentForm.locator('[data-field-error="content"]');
            await expect(contentErr).toBeHidden();
        }
    });
});
