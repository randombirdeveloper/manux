import { test, expect } from '@playwright/test';

const viewports = [
  { name: 'Mobile SE', width: 375, height: 667 },
  { name: 'Mobile Standard', width: 390, height: 844 },
  { name: 'Tablet', width: 768, height: 1024 },
  { name: 'Desktop', width: 1440, height: 900 },
];

const paths = ['/', '/login'];

for (const vp of viewports) {
  test.describe(`Viewport Matrix: ${vp.name} (${vp.width}x${vp.height})`, () => {
    test.use({ viewport: { width: vp.width, height: vp.height } });

    for (const path of paths) {
      test(`verifies layout integrity, horizontal overflow, and touch targets on ${path}`, async ({ page }) => {
        await page.goto(path);
        await expect(page.locator('body')).toBeVisible();

        const hasHorizontalOverflow = await page.evaluate(() => {
          return document.documentElement.scrollWidth > window.innerWidth;
        });
        expect(hasHorizontalOverflow).toBe(false);

        const skipLink = page.locator('a[href="#main-content"], a.skip-link, a.skip-to-content');
        if (await skipLink.count() > 0) {
          await expect(skipLink.first()).toBeAttached();
        }

        if (vp.width < 768) {
          const interactiveItems = page.locator('button, a.btn, input[type="submit"], input[type="button"]');
          const count = await interactiveItems.count();
          for (let i = 0; i < Math.min(count, 5); i++) {
            const box = await interactiveItems.nth(i).boundingBox();
            if (box && box.height > 0) {
              expect(box.height).toBeGreaterThanOrEqual(24);
            }
          }

          const submitButtons = page.locator('button[type="submit"]');
          const submitCount = await submitButtons.count();
          for (let i = 0; i < submitCount; i++) {
            const box = await submitButtons.nth(i).boundingBox();
            if (box && box.height > 0) {
              expect(box.height).toBeGreaterThanOrEqual(36);
            }
          }
        }
      });
    }
  });
}
