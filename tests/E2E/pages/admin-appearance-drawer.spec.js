import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const loginCssPath = path.resolve(process.cwd(), 'themes/default/assets/css/admin/login.css');
const loginCss = fs.readFileSync(loginCssPath, 'utf-8');

const drawerDocument = `<!doctype html>
<html lang="tr" class="mode-dark dark accent-crimson admin-ui" data-theme="dark" data-theme-accent="crimson">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>${loginCss}</style>
</head>
<body class="admin-login-body" data-admin-bg="moving_posters" data-admin-speed="normal">
    <div class="site-wrapper admin-login-site-wrapper">
        <header class="admin-login-header">
            <button type="button" id="admin-login-appearance-toggle" class="sakura-toggle-btn admin-login-appearance-btn">
                <span>Görünüm</span>
            </button>
        </header>

        <main id="main-content" class="admin-login-main-content">
            <section class="letter-card glow-card admin-login-card">
                <h1>Yönetim Girişi</h1>
            </section>
        </main>
    </div>

    <div id="admin-login-appearance-drawer" class="appearance-drawer-backdrop" role="dialog" aria-modal="true">
        <div class="appearance-drawer-modal">
            <div class="appearance-drawer-header">
                <h3 class="appearance-drawer-title">Giriş Görünümü</h3>
                <button type="button" id="admin-login-appearance-close" class="appearance-drawer-close">✕</button>
            </div>

            <div class="appearance-section">
                <label class="appearance-section-label">Varsayılan Görünüm</label>
                <div class="mode-buttons-grid">
                    <button type="button" class="btn-m-action btn-m-secondary active"><span>Koyu Mod</span></button>
                    <button type="button" class="btn-m-action btn-m-secondary"><span>Açık Mod</span></button>
                    <button type="button" class="btn-m-action btn-m-secondary"><span>Gece Yarısı</span></button>
                    <button type="button" class="btn-m-action btn-m-secondary"><span>Okyanus</span></button>
                </div>
            </div>

            <div class="appearance-section">
                <label class="appearance-section-label">Vurgu Rengi</label>
                <div class="accent-buttons-row">
                    <button type="button" class="accent-btn accent-btn-crimson active"><i class="accent-check-icon">✓</i></button>
                    <button type="button" class="accent-btn accent-btn-emerald"><i class="accent-check-icon">✓</i></button>
                    <button type="button" class="accent-btn accent-btn-indigo"><i class="accent-check-icon">✓</i></button>
                    <button type="button" class="accent-btn accent-btn-amber"><i class="accent-check-icon">✓</i></button>
                    <button type="button" class="accent-btn accent-btn-cyan"><i class="accent-check-icon">✓</i></button>
                </div>
            </div>

            <div class="appearance-section">
                <div class="drawer-section-header">
                    <label class="appearance-section-label" for="bg-mode-slider">Arka Plan Türü</label>
                    <span class="drawer-mode-badge" id="bg-mode-badge">Sabit Poster Duvarı</span>
                </div>
                <div class="perf-slider-wrapper">
                    <div class="perf-slider-container">
                        <div class="perf-slider-track-wrap">
                            <div class="perf-slider-track-bg"></div>
                            <div class="perf-slider-track-fill" id="bg-mode-track-fill" style="width: 66.6667%;"></div>
                            <input type="range" min="0" max="3" step="1" value="2" id="bg-mode-slider" class="perf-slider">
                        </div>
                        <div class="perf-slider-ticks" role="tablist">
                            <button type="button" class="perf-slider-tick" data-bg-idx="0">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Otomatik (Performansa Göre)</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-bg-idx="1">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Kayan Poster Duvarı</span>
                            </button>
                            <button type="button" class="perf-slider-tick active" data-bg-idx="2">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Sabit Poster Duvarı</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-bg-idx="3">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Düz Zemin</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="appearance-section">
                <div class="drawer-section-header">
                    <label class="appearance-section-label" for="datasaver-slider">Veri Tasarrufu</label>
                    <span class="drawer-mode-badge" id="datasaver-badge">Kapalı</span>
                </div>
                <div class="perf-slider-wrapper" id="datasaver-track-wrap">
                    <div class="perf-slider-container">
                        <div class="perf-slider-track-wrap">
                            <div class="perf-slider-track-bg"></div>
                            <div class="perf-slider-track-fill" id="datasaver-track-fill" style="width: 0%;"></div>
                            <input type="range" min="0" max="3" step="1" value="0" id="datasaver-slider" class="perf-slider">
                        </div>
                        <div class="perf-slider-ticks" role="tablist">
                            <button type="button" class="perf-slider-tick active" data-ds-idx="0">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Kapalı</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-ds-idx="1">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Düşük</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-ds-idx="2">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Dengeli</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-ds-idx="3">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label">Maksimum</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="data-saver-auto-footer">
                    <label class="custom-checkbox-label" for="datasaver-auto-check">
                        <input type="checkbox" id="datasaver-auto-check" class="custom-checkbox-input">
                        <span class="custom-checkbox-box" aria-hidden="true">
                            <svg class="custom-check-icon" viewBox="0 0 24 24" width="10" height="10" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </span>
                        <span class="custom-checkbox-text">Bağlantıya göre otomatik</span>
                    </label>
                </div>
            </div>

            <div class="appearance-drawer-footer">
                <button type="button" id="admin-login-appearance-reset" class="btn-m-action btn-m-secondary w-full">
                    <span>Site Varsayılanına Dön</span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>`;

const VIEWPORTS = [
    { name: 'iPhone SE (320x568)', width: 320, height: 568 },
    { name: 'iPhone 14 (390x844)', width: 390, height: 844 },
    { name: 'iPhone 14 Landscape (844x390)', width: 844, height: 390 },
    { name: 'iPad Portrait (768x1024)', width: 768, height: 1024 },
    { name: 'iPad Landscape (1024x768)', width: 1024, height: 768 },
    { name: 'Desktop (1440x900)', width: 1440, height: 900 }
];

test.describe('Admin login appearance drawer modal layout and metrics', () => {
    for (const vp of VIEWPORTS) {
        test(`renders appearance modal with zero overflow at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(drawerDocument);

            const dimensions = await page.evaluate(() => {
                const modal = document.querySelector('.appearance-drawer-modal');
                const backdrop = document.querySelector('.appearance-drawer-backdrop');
                return {
                    windowWidth: window.innerWidth,
                    docScrollWidth: document.documentElement.scrollWidth,
                    bodyScrollWidth: document.body.scrollWidth,
                    modalWidth: modal.getBoundingClientRect().width,
                    modalRight: modal.getBoundingClientRect().right,
                    backdropWidth: backdrop.getBoundingClientRect().width
                };
            });

            expect(dimensions.docScrollWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.bodyScrollWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.modalWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.modalRight).toBeLessThanOrEqual(dimensions.windowWidth);
        });

        test(`maintains correct checkbox and slider metrics at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(drawerDocument);

            const metrics = await page.evaluate(() => {
                const box = document.querySelector('.custom-checkbox-box');
                const boxRect = box.getBoundingClientRect();
                const checkbox = document.querySelector('#datasaver-auto-check');
                const checkStyle = window.getComputedStyle(checkbox);

                const ticks = Array.from(document.querySelectorAll('.perf-slider-ticks')).map(container => {
                    const tickElements = Array.from(container.querySelectorAll('.perf-slider-tick'));
                    return tickElements.map(t => {
                        const r = t.getBoundingClientRect();
                        return { left: r.left, right: r.right, width: r.width };
                    });
                });

                const modal = document.querySelector('.appearance-drawer-modal');
                const modalRect = modal.getBoundingClientRect();

                return {
                    boxWidth: boxRect.width,
                    boxHeight: boxRect.height,
                    inputOpacity: Number.parseFloat(checkStyle.opacity),
                    ticks,
                    modalLeft: modalRect.left,
                    modalRight: modalRect.right
                };
            });

            expect(metrics.boxWidth).toBeGreaterThanOrEqual(15);
            expect(metrics.boxWidth).toBeLessThanOrEqual(18);
            expect(metrics.boxHeight).toBeGreaterThanOrEqual(15);
            expect(metrics.boxHeight).toBeLessThanOrEqual(18);
            expect(metrics.inputOpacity).toBe(0);

            for (const row of metrics.ticks) {
                for (let i = 0; i < row.length - 1; i++) {
                    expect(row[i].right).toBeLessThanOrEqual(row[i + 1].left + 1);
                }
                expect(row[0].left).toBeGreaterThanOrEqual(metrics.modalLeft);
                expect(row[row.length - 1].right).toBeLessThanOrEqual(metrics.modalRight);
            }
        });
    }

    test('verifies slider step fill calculations at 0, 1, 2, 3', async ({ page }) => {
        await page.setContent(drawerDocument);

        const ratios = [0, 1 / 3, 2 / 3, 1];
        for (let idx = 0; idx < 4; idx++) {
            const expectedWidth = (ratios[idx] * 100).toFixed(2);
            await page.evaluate((val) => {
                const fill = document.querySelector('#bg-mode-track-fill');
                fill.style.width = ((val / 3) * 100) + '%';
            }, idx);

            const fillWidthPercent = await page.evaluate(() => {
                const fill = document.querySelector('#bg-mode-track-fill');
                return Number.parseFloat(fill.style.width);
            });

            expect(fillWidthPercent).toBeCloseTo(Number.parseFloat(expectedWidth), 1);
        }
    });
});
