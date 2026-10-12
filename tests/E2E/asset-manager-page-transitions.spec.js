import { test, expect } from '@playwright/test';

test.describe('Asset Manager and Page Transitions Verification', () => {
    test('initial load renders asset manager as module with hx-preserve and no module syntax errors', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        await page.goto('/', { waitUntil: 'domcontentloaded' });

        const assetManagerScript = page.locator('#script-asset_manager_js');
        await expect(assetManagerScript).toHaveCount(1);
        await expect(assetManagerScript).toHaveAttribute('type', 'module');
        await expect(assetManagerScript).toHaveAttribute('hx-preserve', 'true');
        await expect(assetManagerScript).not.toHaveAttribute('defer', 'defer');

        const isManagerInitialized = await page.evaluate(() => typeof window.NavigationAssetManager !== 'undefined');
        expect(isManagerInitialized).toBe(true);

        const importErrors = consoleErrors.filter(err => err.includes('Cannot use import statement outside a module'));
        expect(importErrors).toEqual([]);
    });

    test('thread composer loads module scripts and bundled editor styles without asset errors', async ({ page }) => {
        const assetErrors = [];
        const pageErrors = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        page.on('response', response => {
            if (response.status() >= 400 && response.url().includes('/assets/dist/css/editor/')) {
                assetErrors.push(response.url());
            }
        });

        await page.goto('/threads/create', { waitUntil: 'networkidle' });

        await expect(page.locator('#script-attachment_uploader_js')).toHaveAttribute('type', 'module');
        await expect(page.locator('#script-poll_js')).toHaveAttribute('type', 'module');
        await expect(page.locator('#style-theme_critical')).toHaveAttribute('href', /\/build\/assets\/critical-style-/);
        expect(pageErrors.filter(error => error.includes('Cannot use import statement outside a module'))).toEqual([]);
        expect(assetErrors).toEqual([]);
    });

    test('oversized attachment warning can be closed and does not block the composer', async ({ page }) => {
        await page.goto('/threads/create', { waitUntil: 'networkidle' });

        const fileInput = page.locator('[data-attachment-uploader] [data-file-input]');
        await expect(fileInput).toHaveCount(1);
        await fileInput.setInputFiles({
            name: 'oversized-test.pdf',
            mimeType: 'application/pdf',
            buffer: Buffer.alloc((5 * 1024 * 1024) + 1),
        });

        const popup = page.locator('.swal2-popup');
        await expect(popup).toBeVisible();
        await expect(page.locator('.swal2-confirm')).toBeVisible();
        await page.locator('.swal2-confirm').click();
        await expect(popup).toBeHidden();
        await expect(page.locator('[data-attachment-uploader]')).toBeVisible();
    });

    test('failed navigation restores page interaction state', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });
        await page.route('**/threads*', route => route.abort('failed'));

        await page.locator('a[href*="/threads"]').first().click();

        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 2000 });
        await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');
        await expect(page.locator('#main-content')).not.toHaveAttribute('inert', '');

        const pointerEvents = await page.locator('#main-content').evaluate(element => getComputedStyle(element).pointerEvents);
        expect(pointerEvents).toBe('auto');
    });

    test('keeps swapped markup hidden until route assets are ready', async ({ page }) => {
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.route(/leaderboard-[A-Za-z0-9_-]+\.js/, async route => {
            await new Promise(resolve => setTimeout(resolve, 600));
            await route.continue();
        });

        await page.evaluate(() => {
            const link = document.createElement('a');
            link.id = 'asset-readiness-test-link';
            link.href = '/leaderboard';
            link.textContent = 'Leaderboard';
            document.body.appendChild(link);
            window.htmx.process(link);
        });

        await page.locator('#asset-readiness-test-link').click({ noWaitAfter: true });
        await expect(page.locator('body')).toHaveClass(/is-page-assets-pending/, { timeout: 5000 });
        await expect(page.locator('#spa-center-loader')).toHaveClass(/is-visible/);
        await expect(page.locator('#main-content')).toHaveCSS('visibility', 'hidden');

        await expect(page.locator('body')).not.toHaveClass(/is-page-assets-pending/, { timeout: 5000 });
        await expect(page.locator('#spa-center-loader')).not.toHaveClass(/is-visible/);
        await expect(page.locator('#main-content')).toHaveCSS('visibility', 'visible');
    });

    test('transitions between home, discussions, thread detail and leaderboard without F5', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await page.evaluate(() => {
            window.__pageReadyEvents = [];
            document.addEventListener('app:pageReady', event => {
                window.__pageReadyEvents.push({
                    url: event.detail?.targetUrl,
                    transitionType: event.detail?.transitionType
                });
            });
        });

        const initialEventsCount = await page.evaluate(() => window.__pageReadyEvents.length);

        const threadsLink = page.locator('a[href*="/threads"]').first();
        await expect(threadsLink).toBeVisible();
        await threadsLink.click();

        await expect(page).toHaveURL(/\/threads/);
        await expect(page.locator('#main-content')).toBeVisible();

        await page.waitForFunction(
            expectedCount => window.__pageReadyEvents.length > expectedCount,
            initialEventsCount,
            { timeout: 7000 }
        );

        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/);
        await expect(page.locator('#main-content')).not.toHaveAttribute('inert', '');

        const interactionBlocker = await page.evaluate(() => {
            const point = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
            if (!point) return '';
            const blocker = point.closest('.notification-drawer-backdrop, .spotlight-backdrop, .modal-backdrop, .profile-mod-overlay');
            return blocker?.className || '';
        });
        expect(interactionBlocker).toBe('');

        const topicLink = page.locator('a[href*="/thread/"], a[href*="/konu/"], a[href*="/thema/"], .discussion-row__title a, .thread-card__title a').first();
        if (await topicLink.count() > 0 && await topicLink.isVisible()) {
            const topicHref = await topicLink.getAttribute('href');
            expect(topicHref).toBeTruthy();

            const countBeforeTopic = await page.evaluate(() => window.__pageReadyEvents.length);
            await topicLink.click();

            await page.waitForFunction(
                expectedCount => window.__pageReadyEvents.length > expectedCount,
                countBeforeTopic,
                { timeout: 7000 }
            );
            await expect(page.locator('#main-content')).toBeVisible();

            const postbitScript = page.locator('script[src*="postbit"]');
            if (await postbitScript.count() > 0) {
                await expect(postbitScript.first()).toHaveAttribute('type', 'module');
            }
        }

        const countBeforeLeaderboard = await page.evaluate(() => window.__pageReadyEvents.length);
        const leaderboardLink = page.locator('a[href*="/leaderboard"]').first();
        await expect(leaderboardLink).toBeVisible();
        await leaderboardLink.click();

        await expect(page).toHaveURL(/\/leaderboard/);
        await expect(page.locator('#main-content')).toBeVisible();

        await page.waitForFunction(
            expectedCount => window.__pageReadyEvents.length > expectedCount,
            countBeforeLeaderboard,
            { timeout: 7000 }
        );

        const leaderboardStyle = page.locator('link[id="style-leaderboard_css"], link[href*="leaderboard"]');
        await expect(leaderboardStyle.first()).toHaveCount(1);

        const countBeforeBack = await page.evaluate(() => window.__pageReadyEvents.length);
        await page.goBack();

        await page.waitForFunction(
            expectedCount => window.__pageReadyEvents.length > expectedCount,
            countBeforeBack,
            { timeout: 7000 }
        );
        expect(page.url()).not.toContain('/leaderboard');

        const countBeforeForward = await page.evaluate(() => window.__pageReadyEvents.length);
        await page.goForward();

        await page.waitForFunction(
            expectedCount => window.__pageReadyEvents.length > expectedCount,
            countBeforeForward,
            { timeout: 7000 }
        );
        await expect(page).toHaveURL(/\/leaderboard/);

        const importErrors = consoleErrors.filter(err => err.includes('Cannot use import statement outside a module'));
        expect(importErrors).toEqual([]);
    });

    test('admin panel transitions smoothly without full reload and without script errors', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        await page.goto('/admin/login', { waitUntil: 'domcontentloaded' });

        const usernameInput = page.locator('input[name="username"]');
        const passwordInput = page.locator('input[name="password"]');

        if (await usernameInput.count() > 0) {
            await usernameInput.fill('admin');
            await passwordInput.fill('admin123');
            const submitBtn = page.locator('button[type="submit"]');
            await submitBtn.click();
            await page.waitForURL(url => url.pathname.includes('/admin'), { timeout: 10000 });
        }

        await expect(page.locator('#main-content')).toBeVisible();

        const adminAssetScript = page.locator('#script-asset_manager_js');
        if (await adminAssetScript.count() > 0) {
            await expect(adminAssetScript).toHaveAttribute('type', 'module');
            await expect(adminAssetScript).toHaveAttribute('hx-preserve', 'true');
        }

        await page.evaluate(() => {
            window.__adminReadyEvents = [];
            document.addEventListener('app:pageReady', event => {
                window.__adminReadyEvents.push({
                    url: event.detail?.targetUrl,
                    transitionType: event.detail?.transitionType
                });
            });
        });

        const categoriesLink = page.locator('a[href*="/admin/categories"], a[href*="/admin/kategoriler"]').first();
        if (await categoriesLink.count() > 0 && await categoriesLink.isVisible()) {
            const countBeforeTransition = await page.evaluate(() => window.__adminReadyEvents.length);
            await categoriesLink.click();

            await expect(page).toHaveURL(/categories|kategoriler/);
            await expect(page.locator('#main-content')).toBeVisible();

            await page.waitForFunction(
                expectedCount => window.__adminReadyEvents.length > expectedCount,
                countBeforeTransition,
                { timeout: 7000 }
            );
        }

        const importErrors = consoleErrors.filter(err => err.includes('Cannot use import statement outside a module'));
        expect(importErrors).toEqual([]);
    });

    test('rapid clicks under network latency enforces last-click-wins and leaves UI interactable', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', error => consoleErrors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') {
                consoleErrors.push(message.text());
            }
        });

        await page.route('**/*', async (route) => {
            const request = route.request();
            if (request.method() === 'GET' && request.resourceType() === 'document') {
                await new Promise(r => setTimeout(r, 150));
            }
            await route.continue();
        });

        await page.goto('/', { waitUntil: 'domcontentloaded' });

        await page.evaluate(() => {
            const targets = ['/threads', '/', '/leaderboard'];
            const links = targets.map((href, index) => {
                const link = document.createElement('a');
                link.id = `rapid-navigation-${index}`;
                link.href = href;
                link.textContent = href;
                document.body.appendChild(link);
                window.htmx.process(link);
                return link;
            });
            links.forEach(link => link.click());
        });

        await expect(page).toHaveURL(/\/leaderboard/, { timeout: 10000 });
        await expect(page.locator('#main-content')).toBeVisible();

        await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/, { timeout: 5000 });
        await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');
        await expect(page.locator('#main-content')).not.toHaveAttribute('inert', '');

        const isBlocked = await page.evaluate(() => {
            const point = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
            if (!point) return false;
            const blocker = point.closest('.notification-drawer-backdrop:not([hidden]), .spotlight-backdrop:not([hidden]), .modal-backdrop.is-open, .profile-mod-overlay.is-open');
            return Boolean(blocker);
        });
        expect(isBlocked).toBe(false);

        const threadsLink = page.locator('a[href*="/threads?"], a[href="/threads"]').first();
        if (await threadsLink.count() > 0 && await threadsLink.isVisible()) {
            await threadsLink.click();
            await expect(page).toHaveURL(/\/threads/, { timeout: 10000 });
            await expect(page.locator('#main-content')).toBeVisible();
            await expect(page.locator('body')).not.toHaveClass(/is-page-transitioning/);
            await expect(page.locator('#main-content')).not.toHaveAttribute('aria-busy', 'true');
        }

        const importErrors = consoleErrors.filter(err => err.includes('Cannot use import statement outside a module'));
        expect(importErrors).toEqual([]);
    });
});
