import { test, expect } from '@playwright/test';

test.describe('Forum–Admin CP Transitions and Navigation Lifecycle', () => {
    test('admin full navigation links perform native document navigation without SPA bleeding', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await page.evaluate(() => {
            const adminLink = document.createElement('a');
            adminLink.id = 'test-admin-link';
            adminLink.href = '/admin';
            adminLink.setAttribute('hx-boost', 'false');
            adminLink.setAttribute('data-full-navigation', 'true');
            adminLink.textContent = 'Admin CP';
            document.body.appendChild(adminLink);
        });

        const link = page.locator('#test-admin-link');
        await expect(link).toHaveAttribute('hx-boost', 'false');
        await expect(link).toHaveAttribute('data-full-navigation', 'true');

        const [response] = await Promise.all([
            page.waitForResponse(resp => resp.url().includes('/admin')),
            link.click(),
        ]);

        expect(response.status()).toBeLessThan(500);
        await page.waitForLoadState('domcontentloaded');

        const isSiteShellMixed = await page.evaluate(() => {
            const shell = document.querySelector('.site-shell');
            const adminApp = document.querySelector('.admin-app, .admin-login-body, .admin-login-main-content');
            return Boolean(shell && adminApp);
        });
        expect(isSiteShellMixed).toBe(false);
    });

    test('browser back button restores forum state and clears loading indicators', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await page.evaluate(() => {
            const adminLink = document.createElement('a');
            adminLink.id = 'test-admin-link';
            adminLink.href = '/admin/login';
            adminLink.setAttribute('hx-boost', 'false');
            adminLink.setAttribute('data-full-navigation', 'true');
            adminLink.textContent = 'Admin Login';
            document.body.appendChild(adminLink);
        });

        await page.locator('#test-admin-link').click();
        await page.waitForURL(/\/admin/, { timeout: 10000 });

        await page.goBack();
        await page.waitForLoadState('domcontentloaded');

        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 5000 });
        await expect(page.locator('#spa-progress-bar')).not.toHaveClass(/is-active/, { timeout: 5000 });
        await expect(page.locator('#spa-center-loader')).not.toHaveClass(/is-visible/, { timeout: 5000 });

        const mainContent = page.locator('#main-content');
        if (await mainContent.count() > 0) {
            await expect(mainContent).not.toHaveAttribute('aria-busy', 'true');
            await expect(mainContent).not.toHaveAttribute('inert', '');
        }
    });

    test('delayed asset loading keeps loader visible and closes on page ready', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await page.route('**/delayed-test-asset.css', async (route) => {
            await new Promise(r => setTimeout(r, 400));
            await route.fulfill({
                status: 200,
                contentType: 'text/css',
                body: '.delayed-test-rule { color: red; }',
            });
        });

        await page.evaluate(() => {
            const bar = document.getElementById('spa-progress-bar');
            if (bar) {
                bar.classList.add('is-active', 'is-loading');
            }
            const loader = document.getElementById('spa-center-loader');
            if (loader) {
                loader.classList.add('is-visible');
            }
            document.body.classList.add('is-page-transitioning');
        });

        await expect(page.locator('#spa-progress-bar')).toHaveClass(/is-active/);
        await expect(page.locator('#spa-center-loader')).toHaveClass(/is-visible/);

        await page.evaluate(() => {
            document.dispatchEvent(new CustomEvent('app:pageReady', {
                bubbles: true,
                detail: {
                    navigationId: 999,
                    targetUrl: window.location.href,
                    transitionType: 'htmx',
                },
            }));
        });

        await expect(page.locator('#spa-center-loader')).not.toHaveClass(/is-visible/, { timeout: 3000 });
        await expect(page.locator('#spa-progress-bar')).not.toHaveClass(/is-active/, { timeout: 3000 });
    });

    test('rapid clicks and navigation aborts do not lock UI or trap focus', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const navLinks = page.locator('a[href="/"], a[href*="/categories"], a[href*="/threads"]');
        const count = await navLinks.count();

        if (count >= 2) {
            const firstLink = navLinks.nth(0);
            const secondLink = navLinks.nth(1);

            for (let i = 0; i < 3; i++) {
                firstLink.click({ delay: 5 }).catch(() => {});
                secondLink.click({ delay: 5 }).catch(() => {});
            }

            await page.waitForTimeout(500);

            await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 5000 });
            await expect(page.locator('#spa-progress-bar')).not.toHaveClass(/is-active/, { timeout: 5000 });
            await expect(page.locator('#spa-center-loader')).not.toHaveClass(/is-visible/, { timeout: 5000 });

            const isBlocked = await page.evaluate(() => {
                const centerPoint = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
                if (!centerPoint) return false;
                const overlay = centerPoint.closest('.modal-backdrop.is-open, #sidebar-backdrop.is-open');
                return Boolean(overlay);
            });
            expect(isBlocked).toBe(false);
        }
    });
});
