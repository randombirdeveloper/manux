import { test, expect } from '@playwright/test';

const testPages = [
  { name: 'Home Page', path: '/' },
  { name: 'Login Page', path: '/login' },
];

for (const p of testPages) {
  test.describe(`Accessibility Audit: ${p.name} (${p.path})`, () => {
    test('enforces essential WCAG 2.2 AA accessibility contracts', async ({ page }) => {
      await page.goto(p.path);
      await expect(page.locator('body')).toBeVisible();

      const lang = await page.locator('html').getAttribute('lang');
      expect(lang).toBeTruthy();
      expect(['tr', 'en', 'de']).toContain(lang);

      const title = await page.title();
      expect(title.trim().length).toBeGreaterThan(0);

      const unlabelledImages = await page.evaluate(() => {
        const imgs = Array.from(document.querySelectorAll('img'));
        return imgs.filter(img => !img.hasAttribute('alt')).length;
      });
      expect(unlabelledImages).toBe(0);

      const namelessButtons = await page.evaluate(() => {
        const btns = Array.from(document.querySelectorAll('button:not([hidden]):not(.hidden)'));
        return btns.filter(btn => {
          const text = (btn.textContent || '').trim();
          const ariaLabel = btn.getAttribute('aria-label') || '';
          const title = btn.getAttribute('title') || '';
          return !text && !ariaLabel && !title;
        }).length;
      });
      expect(namelessButtons).toBe(0);

      const duplicateIds = await page.evaluate(() => {
        const idElements = Array.from(document.querySelectorAll('[id]'));
        const ids = idElements.map(el => el.id).filter(Boolean);
        const seen = new Set();
        const duplicates = [];
        for (const id of ids) {
          if (seen.has(id)) {
            duplicates.push(id);
          }
          seen.add(id);
        }
        return duplicates;
      });
      expect(duplicateIds).toEqual([]);

      const inputsWithoutLabels = await page.evaluate(() => {
        const inputs = Array.from(document.querySelectorAll('input:not([type="hidden"]):not([hidden])'));
        return inputs.filter(input => {
          const id = input.id;
          const hasLabel = id ? document.querySelector(`label[for="${id}"]`) : null;
          const parentLabel = input.closest('label');
          const ariaLabel = input.getAttribute('aria-label');
          const ariaLabelledby = input.getAttribute('aria-labelledby');
          const placeholder = input.getAttribute('placeholder');
          return !hasLabel && !parentLabel && !ariaLabel && !ariaLabelledby && !placeholder;
        }).length;
      });
      expect(inputsWithoutLabels).toBe(0);
    });
  });
}
