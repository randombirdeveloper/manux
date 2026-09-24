import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

function getAdminCss() {
    const manifestPath = path.resolve(process.cwd(), 'public/build/.vite/manifest.json');
    if (fs.existsSync(manifestPath)) {
        try {
            const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf-8'));
            const entry = manifest['assets/css/admin.css'];
            if (entry && entry.file) {
                const fullCssPath = path.resolve(process.cwd(), 'public/build', entry.file);
                if (fs.existsSync(fullCssPath)) {
                    return fs.readFileSync(fullCssPath, 'utf-8');
                }
            }
        } catch (e) {
            // fallback below
        }
    }
    const adminCssPath = path.resolve(process.cwd(), 'public/build/assets/admin-style-bhy_LmMV.css');
    if (fs.existsSync(adminCssPath)) {
        return fs.readFileSync(adminCssPath, 'utf-8');
    }
    return fs.readFileSync(path.resolve(process.cwd(), 'themes/default/assets/css/admin.css'), 'utf-8');
}

const adminCss = getAdminCss();

function buildAnnouncementsHtml(options = {}) {
    const bannersCount = options.bannersCount ?? 0;
    const theme = options.theme || 'dark';
    const isDark = theme === 'dark';
    const tableContent = options.tableHtml || `
        <div class="admin-empty-state">
            <div class="admin-empty-state__icon"><i class="fa-solid fa-bullhorn"></i></div>
            <div class="admin-empty-state__text">Henüz duyuru oluşturulmadı</div>
            <div class="admin-empty-state__subtext text-xs text-dark-muted mt-1 max-w-sm">İlk duyurunuzu soldaki formdan oluşturabilirsiniz.</div>
        </div>
    `;

    return `<!doctype html>
<html lang="tr" class="${isDark ? 'dark' : 'light'} accent-crimson admin-ui" data-theme="${theme}" data-theme-accent="crimson">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duyurular & Afişler | Admin</title>
    <style>${adminCss}</style>
</head>
<body class="admin-app">
    <div id="admin-layout-container" class="admin-shell">
        <aside id="sidebar" class="admin-sidebar">
            <div class="sidebar-brand-header">Admin Brand</div>
            <nav class="sidebar-nav">
                <a href="#" class="sidebar-nav-item active">
                    <i class="fa-solid fa-bullhorn sidebar-nav-icon"></i>
                    <span class="sidebar-nav-label">Duyurular</span>
                </a>
            </nav>
        </aside>
        <div class="admin-main-column">
            <header class="admin-header">
                <div class="admin-header__left">
                    <span class="font-bold text-white">Yönetim Paneli</span>
                </div>
            </header>
            <main class="admin-main-content" id="main-content">
                <nav class="admin-breadcrumb breadcrumb-container flex items-center gap-2 text-xs py-2 px-1 text-dark-muted mb-4 select-none" aria-label="Breadcrumb">
                    <a href="/admin" class="flex items-center gap-1.5 text-dark-muted hover:text-brand-600 font-medium transition-colors no-underline">
                        <i class="fa-solid fa-house text-[11px]"></i>
                        <span>Admin</span>
                    </a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-dark-muted/40"></i>
                    <span class="font-medium text-dark-muted">İçerik Araçları</span>
                    <i class="fa-solid fa-chevron-right text-[9px] text-dark-muted/40"></i>
                    <span class="font-semibold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-bullhorn text-brand-600 text-[11px]"></i>
                        <span>Duyurular</span>
                    </span>
                </nav>

                <div class="admin-page-container">
                    <div class="admin-page-hero">
                        <div class="admin-page-hero__main">
                            <div class="admin-page-hero__icon">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <div>
                                <h1 class="admin-page-hero__title">
                                    <span>Duyurular & Afişler</span>
                                </h1>
                                <p class="admin-page-hero__subtitle">Ziyaretçilere gösterilecek site duyurularını oluşturun ve yönetin.</p>
                            </div>
                        </div>
                    </div>

                    <div class="admin-announcements-layout">
                        <div class="admin-panel admin-announcements-form-panel p-6">
                            <div class="admin-announcements-card-header">
                                <i class="fa-solid fa-plus-circle text-brand-400"></i>
                                <h2 class="text-sm font-bold text-white">Yeni Duyuru</h2>
                            </div>
                            <form method="POST" action="/admin/announcements/create" class="admin-announcements-form">
                                <input type="hidden" name="_token" value="test-token">

                                <div class="form-group">
                                    <label for="announcement_title" class="form-label form-label--required">
                                        Duyuru Başlığı
                                        <span class="sr-only">(zorunlu)</span>
                                    </label>
                                    <input type="text" id="announcement_title" name="title" required placeholder="Duyuru Başlığı" class="admin-input" aria-required="true">
                                </div>

                                <div class="form-group">
                                    <label for="announcement_content" class="form-label form-label--required">
                                        Duyuru İçeriği
                                        <span class="sr-only">(zorunlu)</span>
                                    </label>
                                    <textarea id="announcement_content" name="content" required rows="3" placeholder="Duyuru İçeriği" class="admin-input" aria-required="true"></textarea>
                                </div>

                                <div class="admin-announcement-select-grid">
                                    <div class="form-group">
                                        <label for="announcement_type" class="form-label">Duyuru Stili</label>
                                        <div class="custom-select-container">
                                            <button type="button" class="custom-select-trigger" id="announcement_type">
                                                <span class="custom-select-display">
                                                    <span class="custom-select-display__content">
                                                        <svg width="14" height="14" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle></svg>
                                                        <span class="custom-select-display__text">Bilgilendirme</span>
                                                    </span>
                                                </span>
                                                <span class="custom-select-chevron">▼</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="announcement_target_audience" class="form-label">Hedef Kitle</label>
                                        <div class="custom-select-container">
                                            <button type="button" class="custom-select-trigger" id="announcement_target_audience">
                                                <span class="custom-select-display">
                                                    <span class="custom-select-display__content">
                                                        <svg width="14" height="14" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path></svg>
                                                        <span class="custom-select-display__text">Tüm Ziyaretçiler</span>
                                                    </span>
                                                </span>
                                                <span class="custom-select-chevron">▼</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin-announcements-switches">
                                    <label class="admin-toggle-row" for="announcement_is_active">
                                        <div class="admin-toggle-text">
                                            <div class="admin-toggle-label text-sm font-semibold text-white">Duyuru aktif</div>
                                            <div class="admin-field-help">Sitede ziyaretçilere ve üyelere gösterilir.</div>
                                        </div>
                                        <span class="admin-toggle">
                                            <input type="checkbox" name="is_active" id="announcement_is_active" value="1" checked class="admin-toggle__input">
                                            <span class="admin-toggle__track" aria-hidden="true"></span>
                                        </span>
                                    </label>

                                    <label class="admin-toggle-row" for="announcement_is_dismissable">
                                        <div class="admin-toggle-text">
                                            <div class="admin-toggle-label text-sm font-semibold text-white">Kullanıcı tarafından kapatılabilir</div>
                                            <div class="admin-field-help">Kullanıcı kapattığında duyuru tekrar gösterilmez.</div>
                                        </div>
                                        <span class="admin-toggle">
                                            <input type="checkbox" name="is_dismissable" id="announcement_is_dismissable" value="1" checked class="admin-toggle__input">
                                            <span class="admin-toggle__track" aria-hidden="true"></span>
                                        </span>
                                    </label>
                                </div>

                                <button type="submit" id="saveAnnouncementBtn" class="admin-btn admin-btn-primary w-full">
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Duyuruyu Kaydet</span>
                                </button>
                            </form>
                        </div>

                        <div class="admin-panel p-6">
                            <div class="flex items-center justify-between pb-4 mb-4 border-b border-dark-border">
                                <div class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-list-ul text-brand-400"></i>
                                    <h2 class="text-sm font-bold text-white">Mevcut Duyurular</h2>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-dark-elevated text-dark-muted border border-dark-border" id="announcementCountBadge">${bannersCount}</span>
                                </div>
                            </div>
                            <div class="admin-announcements-table-wrap">
                                ${tableContent}
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            <footer class="admin-footer">
                <p class="m-0">&copy; 2026 Admin Framework. Tüm hakları saklıdır.</p>
            </footer>
        </div>
    </div>
</body>
</html>`;
}

test.describe('Admin Announcements UI & Cascade Architecture', () => {
    test('verifies save button height, tap target, and padding are not crushed by reset', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const saveBtn = page.locator('#saveAnnouncementBtn');
        await expect(saveBtn).toBeVisible();

        const box = await saveBtn.boundingBox();
        expect(box).not.toBeNull();
        expect(box.height).toBeGreaterThanOrEqual(44);

        const computedHeight = await saveBtn.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                minHeight: style.minHeight,
                paddingTop: style.paddingTop,
                paddingBottom: style.paddingBottom,
                border: style.border,
                display: style.display,
            };
        });

        expect(parseFloat(computedHeight.paddingTop)).toBeGreaterThan(0);
        expect(parseFloat(computedHeight.paddingBottom)).toBeGreaterThan(0);
        expect(['inline-flex', 'flex']).toContain(computedHeight.display);
    });

    test('verifies custom select trigger and display content have proper gap and alignment', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const selectTrigger = page.locator('#announcement_type');
        await expect(selectTrigger).toBeVisible();

        const triggerBox = await selectTrigger.boundingBox();
        expect(triggerBox).not.toBeNull();
        expect(triggerBox.height).toBeGreaterThanOrEqual(40);

        const contentComputed = await page.locator('.custom-select-display__content').first().evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                display: style.display,
                gap: style.gap,
                alignItems: style.alignItems,
            };
        });

        expect(contentComputed.display).toBe('inline-flex');
        expect(contentComputed.gap).toBe('8px');
        expect(contentComputed.alignItems).toBe('center');
    });

    test('verifies breadcrumb hierarchy and translation keys (no raw keys or generic fallback)', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const breadcrumb = page.locator('.admin-breadcrumb');
        await expect(breadcrumb).toBeVisible();
        await expect(breadcrumb).toContainText('İçerik Araçları');
        await expect(breadcrumb).toContainText('Duyurular');
        await expect(breadcrumb).not.toContainText('admin.nav.announcements');
        await expect(breadcrumb).not.toContainText('Genel');
    });

    test('verifies form accessibility: id/for associations and required indicators', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const titleLabel = page.locator('label[for="announcement_title"]');
        await expect(titleLabel).toBeVisible();
        await expect(titleLabel).toHaveClass(/form-label--required/);

        const titleInput = page.locator('#announcement_title');
        await expect(titleInput).toBeVisible();
        await expect(titleInput).toHaveAttribute('aria-required', 'true');

        const contentLabel = page.locator('label[for="announcement_content"]');
        await expect(contentLabel).toBeVisible();
        await expect(contentLabel).toHaveClass(/form-label--required/);

        const contentTextarea = page.locator('#announcement_content');
        await expect(contentTextarea).toBeVisible();
        await expect(contentTextarea).toHaveAttribute('aria-required', 'true');
    });

    test('verifies empty state presentation with bullhorn icon and descriptive text', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml({ bannersCount: 0 }));

        const emptyState = page.locator('.admin-empty-state');
        await expect(emptyState).toBeVisible();

        const icon = emptyState.locator('.fa-bullhorn');
        await expect(icon).toBeAttached();

        const title = emptyState.locator('.admin-empty-state__text');
        await expect(title).toHaveText('Henüz duyuru oluşturulmadı');

        const subtext = emptyState.locator('.admin-empty-state__subtext');
        await expect(subtext).toHaveText('İlk duyurunuzu soldaki formdan oluşturabilirsiniz.');

        const badge = page.locator('#announcementCountBadge');
        await expect(badge).toHaveText('0');
    });

    test('verifies card header spacing to first form field is exactly 20px and form-group bottom margin is reset', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const cardHeader = page.locator('.admin-announcements-card-header');
        await expect(cardHeader).toBeVisible();

        const headerMetrics = await cardHeader.evaluate((el) => {
            const style = window.getComputedStyle(el);
            const rect = el.getBoundingClientRect();
            return {
                marginBottom: style.marginBottom,
                paddingBottom: style.paddingBottom,
                borderBottomWidth: style.borderBottomWidth,
                bottom: rect.bottom,
            };
        });

        expect(headerMetrics.marginBottom).toBe('20px');

        const firstFormGroup = page.locator('.admin-announcements-form .form-group').first();
        const firstGroupMetrics = await firstFormGroup.evaluate((el) => {
            const style = window.getComputedStyle(el);
            const rect = el.getBoundingClientRect();
            return {
                marginTop: style.marginTop,
                marginBottom: style.marginBottom,
                top: rect.top,
            };
        });

        expect(firstGroupMetrics.marginBottom).toBe('0px');
        const actualGap = firstGroupMetrics.top - headerMetrics.bottom;
        expect(Math.abs(actualGap - 20)).toBeLessThanOrEqual(1);

        const formComputed = await page.locator('.admin-announcements-form').evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                display: style.display,
                rowGap: style.rowGap,
            };
        });
        expect(formComputed.display).toBe('grid');
        expect(formComputed.rowGap).toBe('20px');
    });

    test('verifies switch cards fill 100% width of panel container and switch control is 44x24px', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const switchesContainer = page.locator('.admin-announcements-switches');
        await expect(switchesContainer).toBeVisible();

        const containerBox = await switchesContainer.boundingBox();
        expect(containerBox).not.toBeNull();

        const containerComputed = await switchesContainer.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                display: style.display,
                rowGap: style.rowGap,
            };
        });
        expect(containerComputed.display).toBe('grid');
        expect(containerComputed.rowGap).toBe('12px');

        const toggleRows = page.locator('.admin-toggle-row');
        expect(await toggleRows.count()).toBe(2);

        for (let i = 0; i < 2; i++) {
            const row = toggleRows.nth(i);
            await expect(row).toBeVisible();
            const rowBox = await row.boundingBox();
            expect(rowBox).not.toBeNull();

            // Switch card fills 100% of container width
            expect(Math.abs(rowBox.width - containerBox.width)).toBeLessThanOrEqual(1.5);
            expect(rowBox.height).toBeGreaterThanOrEqual(44);

            // Switch control itself is 44x24px
            const toggle = row.locator('.admin-toggle');
            const toggleBox = await toggle.boundingBox();
            expect(toggleBox).not.toBeNull();
            expect(Math.abs(toggleBox.width - 44)).toBeLessThanOrEqual(1);
            expect(Math.abs(toggleBox.height - 24)).toBeLessThanOrEqual(1);

            // Verify thumb measurements and containment
            const track = row.locator('.admin-toggle__track');
            const trackBox = await track.boundingBox();
            expect(trackBox).not.toBeNull();
            expect(Math.abs(trackBox.width - 44)).toBeLessThanOrEqual(1);
            expect(Math.abs(trackBox.height - 24)).toBeLessThanOrEqual(1);

            const thumbStyle = await track.evaluate((el) => {
                const after = window.getComputedStyle(el, '::after');
                return {
                    width: after.width,
                    height: after.height,
                    transform: after.transform,
                    borderRadius: after.borderRadius,
                };
            });

            expect(thumbStyle.width).toBe('18px');
            expect(thumbStyle.height).toBe('18px');
            expect(thumbStyle.transform).toContain('matrix');

            // Text container has flex: 1 1 auto, min-width: 0
            const textEl = row.locator('.admin-toggle-text');
            const textComputed = await textEl.evaluate((el) => {
                const style = window.getComputedStyle(el);
                return {
                    minWidth: style.minWidth,
                    flexGrow: style.flexGrow,
                };
            });
            expect(textComputed.minWidth).toBe('0px');
            expect(textComputed.flexGrow).toBe('1');
        }
    });

    test('verifies switch thumb stays within boundaries when toggled and focus works properly', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml());

        const firstInput = page.locator('#announcement_is_active');
        const firstTrack = page.locator('label[for="announcement_is_active"] .admin-toggle__track');

        // Initially checked
        expect(await firstInput.isChecked()).toBe(true);

        // Click to uncheck
        await page.locator('label[for="announcement_is_active"]').click();
        expect(await firstInput.isChecked()).toBe(false);

        // Wait for CSS transition (200ms) to complete
        await page.waitForTimeout(250);

        const uncheckTransform = await firstTrack.evaluate((el) => {
            return window.getComputedStyle(el, '::after').transform;
        });
        expect(uncheckTransform === 'none' || uncheckTransform.includes('matrix(1, 0, 0, 1, 0, 0)')).toBe(true);

        // Click to re-check
        await page.locator('label[for="announcement_is_active"]').click();
        expect(await firstInput.isChecked()).toBe(true);

        await page.waitForTimeout(250);

        const checkTransform = await firstTrack.evaluate((el) => {
            return window.getComputedStyle(el, '::after').transform;
        });
        expect(checkTransform).toContain('matrix');
        expect(checkTransform).toContain('20');

        // Test keyboard focus
        await firstInput.focus();
        const focusRing = await firstTrack.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                boxShadow: style.boxShadow,
                borderColor: style.borderColor,
            };
        });
        expect(focusRing.boxShadow).toContain('rgb');

        // Toggle via keyboard space
        await page.keyboard.press('Space');
        expect(await firstInput.isChecked()).toBe(false);
    });

    test('verifies light mode renders toggle rows and forms cleanly without checkbox bleed', async ({ page }) => {
        await page.setContent(buildAnnouncementsHtml({ theme: 'light' }));

        const toggleRows = page.locator('.admin-toggle-row');
        await expect(toggleRows.first()).toBeVisible();

        const inputBleedCheck = await page.locator('.admin-toggle__input').first().evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
                opacity: style.opacity,
                width: style.width,
                appearance: style.appearance,
            };
        });

        expect(inputBleedCheck.opacity).toBe('0');

        const labelDisplay = await toggleRows.first().evaluate((el) => {
            return window.getComputedStyle(el).display;
        });
        expect(labelDisplay).toBe('flex');
    });

    test('verifies footer is properly aligned at the bottom and layout does not horizontally overflow across 360px, 768px, 1440px', async ({ page }) => {
        fs.mkdirSync('tests/artifacts', { recursive: true });

        for (const viewport of [
            { width: 1440, height: 900, name: 'desktop' },
            { width: 768, height: 1024, name: 'tablet' },
            { width: 360, height: 800, name: 'mobile_360' },
        ]) {
            await page.setViewportSize({ width: viewport.width, height: viewport.height });
            await page.setContent(buildAnnouncementsHtml());

            const footer = page.locator('.admin-footer');
            await expect(footer).toBeVisible();

            const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
            const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
            expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 1);

            if (viewport.name === 'desktop') {
                await page.screenshot({ path: 'tests/artifacts/announcements_desktop.png' });
            } else if (viewport.name === 'mobile_360') {
                await page.screenshot({ path: 'tests/artifacts/announcements_mobile.png' });
            }
        }
    });
});
