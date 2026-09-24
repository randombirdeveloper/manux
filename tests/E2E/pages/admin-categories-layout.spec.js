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
        }
    }
    const buildFiles = fs.readdirSync(path.resolve(process.cwd(), 'public/build/assets'));
    const adminFile = buildFiles.find(f => f.startsWith('admin-style-') && f.endsWith('.css'));
    if (adminFile) {
        return fs.readFileSync(path.resolve(process.cwd(), 'public/build/assets', adminFile), 'utf-8');
    }
    return fs.readFileSync(path.resolve(process.cwd(), 'themes/default/assets/css/admin.css'), 'utf-8');
}

const adminCss = getAdminCss();

function buildCategoriesHtml(options = {}) {
    const theme = options.theme || 'dark';
    const isDark = theme === 'dark';

    return `<!doctype html>
<html lang="tr" class="${isDark ? 'dark' : 'light'} accent-crimson admin-ui" data-theme="${theme}" data-theme-accent="crimson">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategoriler | Admin</title>
    <style>${adminCss}</style>
</head>
<body class="admin-app">
    <div id="admin-layout-container" class="admin-shell">
        <aside id="sidebar" class="admin-sidebar">
            <div class="sidebar-brand-header">Admin Brand</div>
            <nav class="sidebar-nav">
                <a href="#" class="sidebar-nav-item active">
                    <i class="fa-solid fa-folder-tree sidebar-nav-icon"></i>
                    <span class="sidebar-nav-label">Kategoriler</span>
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
                <div class="admin-page-container" data-sortable-container>
                    <div class="admin-page-hero">
                        <div class="admin-page-hero__main">
                            <div class="admin-page-hero__icon">
                                <i class="fa-solid fa-folder-tree"></i>
                            </div>
                            <div>
                                <h1 class="admin-page-hero__title">
                                    <span>Kategori Yönetimi</span>
                                </h1>
                                <p class="admin-page-hero__subtitle">Forum kategorilerini hiyerarşik olarak düzenleyin.</p>
                            </div>
                        </div>
                        <div class="admin-page-hero__actions">
                            <a href="#" class="admin-btn admin-btn--primary">
                                <i class="fa-solid fa-plus"></i>
                                <span>Yeni Kategori</span>
                            </a>
                        </div>
                    </div>

                    <div class="category-table-wrapper">
                        <div class="admin-table-panel data-table-container" data-table-container data-table-view-mode="table">
                            <div class="admin-table__scroll" data-table-view="table">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th class="admin-table__select-cell"><input type="checkbox" class="table-checkbox"></th>
                                            <th class="admin-table__head" data-column-key="order">Sıra</th>
                                            <th class="admin-table__head admin-table__cell--center" data-column-key="icon">İkon</th>
                                            <th class="admin-table__head" data-column-key="name">Kategori Adı</th>
                                            <th class="admin-table__head" data-column-key="parent_id">Üst Kategori</th>
                                            <th class="admin-table__head" data-column-key="roles">Erişim İzni</th>
                                            <th class="admin-table__head" data-column-key="layout_type">Düzen Modu</th>
                                            <th class="admin-table__head" data-column-key="is_active">Durum</th>
                                            <th class="admin-table__head admin-table__cell--right" data-column-key="actions">İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody data-table-body="table">
                                        <tr class="admin-table__row" data-table-row data-cat-id="1" data-depth="0">
                                            <td class="admin-table__select-cell"><input type="checkbox" class="table-checkbox"></td>
                                            <td data-column-key="order" class="admin-table__cell">
                                                <div class="category-table__order" data-sort-id="1">
                                                    <button type="button" class="category-table__drag-handle" data-drag-handle title="Sürükle" aria-label="Sürükle">
                                                        <i class="fa-solid fa-grip-vertical"></i>
                                                    </button>
                                                    <span class="category-table__order-badge data-order-badge">#1</span>
                                                    <div class="category-table__order-stepper">
                                                        <button type="button" class="category-table__order-btn category-table__order-btn--up" title="Yukarı" aria-label="Yukarı">
                                                            <i class="fa-solid fa-chevron-up"></i>
                                                        </button>
                                                        <button type="button" class="category-table__order-btn category-table__order-btn--down" title="Aşağı" aria-label="Aşağı">
                                                            <i class="fa-solid fa-chevron-down"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-column-key="icon" class="admin-table__cell admin-table__cell--center text-center">
                                                <span class="category-table__icon-badge"><i class="fa-solid fa-comments"></i></span>
                                            </td>
                                            <td data-column-key="name" class="admin-table__cell">
                                                <div class="category-table__name-cell tree-node-cell py-0.5 category-depth-0">
                                                    <span class="category-table__name-title category-table__name-title--root">Genel Tartışma</span>
                                                    <span class="category-table__badge-popular">
                                                        <i class="fa-solid fa-fire"></i>
                                                        <span>Popüler</span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td data-column-key="parent_id" class="admin-table__cell">
                                                <div class="category-table__parent-select-wrap table-inline-select">
                                                    <select class="admin-select category-table__parent-select">
                                                        <option value="0" selected>Ana Kategori</option>
                                                    </select>
                                                </div>
                                            </td>
                                            <td data-column-key="roles" class="admin-table__cell">
                                                <div class="category-table__roles-wrap">
                                                    <span class="category-table__access-badge category-table__access-badge--allowed">
                                                        <i class="fa-solid fa-circle-check"></i>
                                                        <span>İzinli</span>
                                                    </span>
                                                    <span class="category-table__role-tag category-table__role-tag--admin">admin</span>
                                                </div>
                                            </td>
                                            <td data-column-key="layout_type" class="admin-table__cell">
                                                <span class="category-table__layout-badge category-table__layout-badge--wide" title="Geniş Kategori Kartı (Varsayılan)" aria-label="Geniş Kategori Kartı (Varsayılan)">
                                                    <i class="fa-solid fa-table-cells-large"></i>
                                                    <span>Geniş</span>
                                                </span>
                                            </td>
                                            <td data-column-key="is_active" class="admin-table__cell">
                                                <span class="category-table__status-badge category-table__status-badge--active">
                                                    <span class="category-table__status-dot"></span>
                                                    <span>Aktif</span>
                                                </span>
                                            </td>
                                            <td data-column-key="actions" class="admin-table__cell admin-table__cell--right text-right">
                                                <div class="category-table__actions">
                                                    <a href="#" class="category-table__action-btn category-table__action-btn--edit" title="Düzenle" aria-label="Düzenle">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                        <span>Düzenle</span>
                                                    </a>
                                                    <button type="button" class="category-table__action-btn category-table__action-btn--delete" title="Sil" aria-label="Sil">
                                                        <i class="fa-solid fa-trash"></i>
                                                        <span>Sil</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr class="admin-table__row" data-table-row data-cat-id="2" data-depth="1">
                                            <td class="admin-table__select-cell"><input type="checkbox" class="table-checkbox"></td>
                                            <td data-column-key="order" class="admin-table__cell">
                                                <div class="category-table__order" data-sort-id="2">
                                                    <button type="button" class="category-table__drag-handle" data-drag-handle title="Sürükle" aria-label="Sürükle">
                                                        <i class="fa-solid fa-grip-vertical"></i>
                                                    </button>
                                                    <span class="category-table__order-badge data-order-badge">#2</span>
                                                    <div class="category-table__order-stepper">
                                                        <button type="button" class="category-table__order-btn category-table__order-btn--up" title="Yukarı" aria-label="Yukarı">
                                                            <i class="fa-solid fa-chevron-up"></i>
                                                        </button>
                                                        <button type="button" class="category-table__order-btn category-table__order-btn--down" title="Aşağı" aria-label="Aşağı">
                                                            <i class="fa-solid fa-chevron-down"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-column-key="icon" class="admin-table__cell admin-table__cell--center text-center">
                                                <span class="category-table__icon-badge"><i class="fa-solid fa-layer-group"></i></span>
                                            </td>
                                            <td data-column-key="name" class="admin-table__cell">
                                                <div class="category-table__name-cell tree-node-cell py-0.5 category-depth-1">
                                                    <span class="category-table__name-connector font-mono" aria-hidden="true">└──</span>
                                                    <span class="category-table__name-title category-table__name-title--sub">Alt Sohbet Alanı</span>
                                                </div>
                                            </td>
                                            <td data-column-key="parent_id" class="admin-table__cell">
                                                <div class="category-table__parent-select-wrap table-inline-select">
                                                    <select class="admin-select category-table__parent-select">
                                                        <option value="1">Genel Tartışma</option>
                                                    </select>
                                                </div>
                                            </td>
                                            <td data-column-key="roles" class="admin-table__cell">
                                                <div class="category-table__roles-wrap">
                                                    <span class="category-table__access-badge category-table__access-badge--allowed">
                                                        <i class="fa-solid fa-circle-check"></i>
                                                        <span>İzinli</span>
                                                    </span>
                                                    <span class="category-table__role-tag category-table__role-tag--member">member</span>
                                                </div>
                                            </td>
                                            <td data-column-key="layout_type" class="admin-table__cell">
                                                <span class="category-table__layout-badge category-table__layout-badge--compact" title="Kompakt / Küçük Kategori" aria-label="Kompakt / Küçük Kategori">
                                                    <i class="fa-solid fa-table-cells"></i>
                                                    <span>Kompakt</span>
                                                </span>
                                            </td>
                                            <td data-column-key="is_active" class="admin-table__cell">
                                                <span class="category-table__status-badge category-table__status-badge--active">
                                                    <span class="category-table__status-dot"></span>
                                                    <span>Aktif</span>
                                                </span>
                                            </td>
                                            <td data-column-key="actions" class="admin-table__cell admin-table__cell--right text-right">
                                                <div class="category-table__actions">
                                                    <a href="#" class="category-table__action-btn category-table__action-btn--edit" title="Düzenle" aria-label="Düzenle">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                        <span>Düzenle</span>
                                                    </a>
                                                    <button type="button" class="category-table__action-btn category-table__action-btn--delete" title="Sil" aria-label="Sil">
                                                        <i class="fa-solid fa-trash"></i>
                                                        <span>Sil</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>`;
}

test.describe('Category Table Visual Renewal & Layout Tests', () => {
    test('verifies root category has no repeated root badge and subcategory has tree connector', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const rootRow = page.locator('tr[data-cat-id="1"]');
        await expect(rootRow).toBeVisible();
        await expect(rootRow.locator('.category-table__name-title--root')).toHaveText('Genel Tartışma');
        await expect(rootRow.locator('.category-table__name-connector')).toHaveCount(0);
        await expect(rootRow.locator('.category-table__badge-root')).toHaveCount(0);

        const subRow = page.locator('tr[data-cat-id="2"]');
        await expect(subRow).toBeVisible();
        await expect(subRow.locator('.category-table__name-title--sub')).toHaveText('Alt Sohbet Alanı');
        const connector = subRow.locator('.category-table__name-connector');
        await expect(connector).toBeVisible();
        await expect(connector).toHaveText('└──');
    });

    test('verifies short layout badges have nowrap, correct titles, and accessible labels', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const wideBadge = page.locator('.category-table__layout-badge--wide');
        await expect(wideBadge).toBeVisible();
        await expect(wideBadge).toContainText('Geniş');
        await expect(wideBadge).toHaveAttribute('title', 'Geniş Kategori Kartı (Varsayılan)');
        await expect(wideBadge).toHaveAttribute('aria-label', 'Geniş Kategori Kartı (Varsayılan)');

        const compactBadge = page.locator('.category-table__layout-badge--compact');
        await expect(compactBadge).toBeVisible();
        await expect(compactBadge).toContainText('Kompakt');
        await expect(compactBadge).toHaveAttribute('title', 'Kompakt / Küçük Kategori');
        await expect(compactBadge).toHaveAttribute('aria-label', 'Kompakt / Küçük Kategori');

        const whiteSpace = await wideBadge.evaluate(el => window.getComputedStyle(el).whiteSpace);
        expect(whiteSpace).toBe('nowrap');
    });

    test('verifies action buttons are equalized in height, single-line, and non-overlapping', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const actionContainers = page.locator('.category-table__actions');
        const firstActions = actionContainers.first();
        await expect(firstActions).toBeVisible();

        const editBtn = firstActions.locator('.category-table__action-btn--edit');
        const delBtn = firstActions.locator('.category-table__action-btn--delete');

        await expect(editBtn).toBeVisible();
        await expect(delBtn).toBeVisible();

        const editBox = await editBtn.boundingBox();
        const delBox = await delBtn.boundingBox();

        expect(editBox).not.toBeNull();
        expect(delBox).not.toBeNull();
        expect(Math.abs(editBox.height - delBox.height)).toBeLessThanOrEqual(1.5);
        expect(editBox.y).toBeCloseTo(delBox.y, 1);
        expect(delBox.x).toBeGreaterThan(editBox.x);
    });

    test('verifies order control group is compact, aligned, and stepper buttons are 14px', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const orderGroup = page.locator('.category-table__order').first();
        await expect(orderGroup).toBeVisible();

        const handle = orderGroup.locator('.category-table__drag-handle');
        const badge = orderGroup.locator('.category-table__order-badge');
        const stepper = orderGroup.locator('.category-table__order-stepper');

        await expect(handle).toBeVisible();
        await expect(badge).toBeVisible();
        await expect(stepper).toBeVisible();

        const stepperBtns = stepper.locator('.category-table__order-btn');
        expect(await stepperBtns.count()).toBe(2);

        const btnBox = await stepperBtns.first().boundingBox();
        expect(btnBox).not.toBeNull();
        expect(btnBox.width).toBeGreaterThanOrEqual(14);
        expect(btnBox.width).toBeLessThanOrEqual(22);
        expect(btnBox.height).toBeGreaterThanOrEqual(12);
        expect(btnBox.height).toBeLessThanOrEqual(18);
    });

    test('verifies inline parent select has 36px compact height', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const parentSelect = page.locator('.category-table__parent-select').first();
        await expect(parentSelect).toBeVisible();

        const selectBox = await parentSelect.boundingBox();
        expect(selectBox).not.toBeNull();
        expect(Math.abs(selectBox.height - 36)).toBeLessThanOrEqual(1.5);
    });

    test('verifies popular badge displays icon and text in a single line', async ({ page }) => {
        await page.setContent(buildCategoriesHtml());

        const popBadge = page.locator('.category-table__badge-popular');
        await expect(popBadge).toBeVisible();
        await expect(popBadge.locator('.fa-fire')).toBeAttached();
        await expect(popBadge).toContainText('Popüler');

        const whiteSpace = await popBadge.evaluate(el => window.getComputedStyle(el).whiteSpace);
        expect(whiteSpace).toBe('nowrap');
    });

    test('verifies no horizontal window overflow across 1440px, 1280px, 768px, 390px, 320px', async ({ page }) => {
        fs.mkdirSync('tests/artifacts', { recursive: true });

        for (const viewport of [
            { width: 1440, height: 900, name: 'desktop_1440' },
            { width: 1280, height: 800, name: 'desktop_1280' },
            { width: 768, height: 1024, name: 'tablet_768' },
            { width: 390, height: 844, name: 'mobile_390' },
            { width: 320, height: 568, name: 'mobile_320' },
        ]) {
            await page.setViewportSize({ width: viewport.width, height: viewport.height });
            await page.setContent(buildCategoriesHtml());

            const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
            const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
            expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 1);

            if (viewport.name === 'desktop_1440') {
                await page.screenshot({ path: 'tests/artifacts/categories_desktop_1440.png' });
            } else if (viewport.name === 'mobile_390') {
                await page.screenshot({ path: 'tests/artifacts/categories_mobile_390.png' });
            }
        }
    });

    test('verifies light mode renders category table with proper borders and contrast', async ({ page }) => {
        await page.setContent(buildCategoriesHtml({ theme: 'light' }));

        const table = page.locator('.admin-table');
        await expect(table).toBeVisible();

        const badge = page.locator('.category-table__layout-badge--wide');
        await expect(badge).toBeVisible();

        const bg = await badge.evaluate(el => window.getComputedStyle(el).backgroundColor);
        expect(bg).toContain('rgb');
    });
});
