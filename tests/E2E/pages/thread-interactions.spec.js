import { test, expect } from '@playwright/test';

test('postbit modes change the layout and persist after reload', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/threads/3?lang=tr');
    await page.locator('[data-postbit-mode="vertical"]').click();
    await expect(page.locator('[data-postbit-mode="vertical"]')).toHaveAttribute('aria-pressed', 'true');
    const body = page.locator('.postbit__body-wrap').first();
    await expect(body).toHaveCSS('flex-direction', 'column');
    const user = await page.locator('.postbit__user').first().boundingBox();
    const message = await page.locator('.postbit__content-wrap').first().boundingBox();
    expect(message.y).toBeGreaterThanOrEqual(user.y + user.height);
    await page.reload();
    await expect(page.locator('[data-postbit-mode="vertical"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(body).toHaveCSS('flex-direction', 'column');
    await page.locator('[data-postbit-mode="horizontal"]').click();
    await expect(body).toHaveCSS('flex-direction', 'row');
});

test('member card opens by keyboard, survives reinitialization and restores focus', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
        window.cspViolations = [];
        document.addEventListener('securitypolicyviolation', event => window.cspViolations.push(event.violatedDirective));
    });
    await page.goto('/threads/3?lang=tr');
    await page.evaluate(() => { window.initUserHoverCard(); window.initUserHoverCard(); });
    const trigger = page.locator('[data-user-card-trigger]').first();
    const card = page.locator('#user-hover-card');
    await expect(card).toHaveCount(1);
    await trigger.focus();
    await page.keyboard.press('Enter');
    await expect(card).toBeVisible();
    await expect(card.locator('[data-card-username]')).toHaveText(await trigger.getAttribute('data-username'));
    await expect(card).toHaveAttribute('aria-modal', 'false');
    const rect = await card.boundingBox();
    expect(rect.x).toBeGreaterThanOrEqual(0);
    expect(rect.x + rect.width).toBeLessThanOrEqual(1440);
    expect(rect.y + rect.height).toBeLessThanOrEqual(1000);
    await page.keyboard.press('Escape');
    await expect(card).toBeHidden();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await expect(card).toBeVisible();
    await card.locator('button[data-user-card-close]').click();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await page.locator('h1').click();
    await expect(card).toBeHidden();
    expect(errors).toEqual([]);
    expect(await page.evaluate(() => window.cspViolations)).toEqual([]);
});

test('mobile member panel traps focus, closes and does not overflow', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/threads/3?lang=tr');
    const trigger = page.locator('[data-user-card-trigger]').first();
    await trigger.click();
    const card = page.locator('#user-hover-card');
    await expect(card).toHaveAttribute('aria-modal', 'true');
    for (let i = 0; i < 5; i++) {
        await page.keyboard.press('Tab');
        expect(await card.evaluate(el => el.contains(document.activeElement))).toBe(true);
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.keyboard.press('Escape');
    await expect(card).toBeHidden();
    await expect(trigger).toBeFocused();
});

test('HTMX fragment includes member card and mode selector', async ({ request }) => {
    const response = await request.get('/threads/3?lang=tr', { headers: { 'HX-Request': 'true' } });
    expect(response.ok()).toBe(true);
    const html = await response.text();
    expect(html.match(/id="user-hover-card"/g)).toHaveLength(1);
    expect(html).toContain('data-postbit-mode=');
});

test('thread page reflows across widths and respects reduced motion', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/threads/3?lang=de');
    for (const width of [320, 390, 587, 768, 1024, 1440, 1920]) {
        await page.setViewportSize({ width, height: 1000 });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `overflow at ${width}`).toBe(true);
    }
    await expect(page.locator('.thread-locked-notice .thread-lock-icon i')).toHaveCSS('animation-name', 'none');
});
