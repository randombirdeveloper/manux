import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver Track Control and Bulk Status Card', () => {
    const dataSaverSource = readFileSync(
        resolve(__dirname, '../../public/assets/js/data-saver.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = (bodyHtml) => {
        const html = `
            <!doctype html>
            <html class="dark" data-theme="dark">
            <head>
                <meta name="user-id" content="1">
            </head>
            <body>
                ${bodyHtml}
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;

        const store = new Map();
        Object.defineProperty(window, 'localStorage', {
            value: {
                getItem: vi.fn((key) => store.get(key) || null),
                setItem: vi.fn((key, val) => store.set(key, String(val))),
                removeItem: vi.fn((key) => store.delete(key)),
                clear: vi.fn(() => store.clear())
            },
            configurable: true
        });

        window.eval(dataSaverSource);
    };

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('interactively updates track slider, fill, ticks, and detail card on input', () => {
        createEnvironment(`
            <div class="data-saver-control" data-data-saver-container id="test-ctrl">
                <span class="badge" data-saver-badge>Off</span>
                <span class="badge hidden" data-saver-blocked-counter>0</span>
                <div class="data-saver-track-wrapper">
                    <div class="perf-slider-container">
                        <div class="perf-slider-track-wrap">
                            <div class="data-saver-track-fill" data-saver-track-fill></div>
                            <input type="range" min="0" max="3" step="1" value="0" data-saver-slider class="perf-slider" />
                        </div>
                        <div class="perf-slider-ticks">
                            <button type="button" class="perf-slider-tick active" data-level-idx="0" data-level-key="off">
                                <span class="perf-slider-tick__label">Kapalı</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-level-idx="1" data-level-key="low">
                                <span class="perf-slider-tick__label">Eko</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-level-idx="2" data-level-key="medium">
                                <span class="perf-slider-tick__label">Dengeli</span>
                            </button>
                            <button type="button" class="perf-slider-tick" data-level-idx="3" data-level-key="high">
                                <span class="perf-slider-tick__label">Maksimum</span>
                            </button>
                        </div>
                    </div>
                    <div class="data-saver-detail-card" data-saver-detail-card
                         data-desc-off="Off description"
                         data-desc-medium="Medium description"
                         data-label-off="Kapalı"
                         data-label-medium="Dengeli">
                        <div data-saver-detail-icon></div>
                        <span data-saver-detail-title>Kapalı</span>
                        <p data-saver-detail-desc>Off description</p>
                    </div>
                </div>
                <input type="checkbox" data-saver-auto-check />
            </div>
        `);

        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const slider = document.querySelector('[data-saver-slider]');
        const fill = document.querySelector('[data-saver-track-fill]');
        const ticks = document.querySelectorAll('.perf-slider-tick');
        const detailTitle = document.querySelector('[data-saver-detail-title]');
        const detailDesc = document.querySelector('[data-saver-detail-desc]');

        slider.value = '2';
        slider.dispatchEvent(new window.Event('input', { bubbles: true }));

        expect(window.DataSaver.getRawLevel()).toBe('medium');
        expect(fill.style.width).toBe('66.66666666666666%');
        expect(ticks[2].classList.contains('active')).toBe(true);
        expect(ticks[0].classList.contains('active')).toBe(false);
        expect(detailTitle.textContent).toBe('Dengeli');
        expect(detailDesc.textContent).toBe('Medium description');
    });

    it('updates level when a tick button is clicked', () => {
        createEnvironment(`
            <div class="data-saver-control">
                <input type="range" min="0" max="3" step="1" value="0" data-saver-slider class="perf-slider" />
                <div class="perf-slider-ticks">
                    <button type="button" class="perf-slider-tick" data-level-idx="3" data-level-key="high">
                        <span>Maksimum</span>
                    </button>
                </div>
            </div>
        `);

        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const highTick = document.querySelector('.perf-slider-tick[data-level-idx="3"]');
        highTick.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(window.DataSaver.getRawLevel()).toBe('high');
        const slider = document.querySelector('[data-saver-slider]');
        expect(slider.value).toBe('3');
    });

    it('renders bulk bar as a status-card inside site-container and aligns it properly', () => {
        createEnvironment(`
            <div data-data-saver-container
                 data-bulk-title="Veri Tasarrufu"
                 data-blocked-template=":count medya engellendi"
                 data-load-page-media="Bu alandaki resimleri yükle"></div>
            <main id="main-content" class="site-main">
                <div class="site-container py-6">
                    <div class="site-breadcrumbs">Home > Category</div>
                    <div class="category-header-card">Header Card</div>
                    <div class="post-content">
                        <img src="https://example.com/1.jpg" alt="Img 1" />
                        <img src="https://example.com/2.jpg" alt="Img 2" />
                    </div>
                </div>
            </main>
        `);

        window.DataSaver.setLevel('high');
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const bulkBar = document.querySelector('.data-saver-region-bar');
        expect(bulkBar).not.toBeNull();

        const siteContainer = document.querySelector('.site-container');
        expect(siteContainer.contains(bulkBar)).toBe(true);
        expect(document.querySelector('main > .data-saver-region-bar')).toBeNull();

        expect(bulkBar.classList.contains('status-card')).toBe(true);
        expect(bulkBar.classList.contains('status-card--warning')).toBe(true);
        expect(bulkBar.querySelector('.status-card__icon-wrap')).not.toBeNull();
        expect(bulkBar.querySelector('.status-card__content')).not.toBeNull();
        expect(bulkBar.querySelector('.status-card__actions')).not.toBeNull();
        expect(bulkBar.querySelector('[data-load-region-media]')).not.toBeNull();
        expect(bulkBar.querySelector('[data-bulk-message]').textContent).toBe('2 medya engellendi');
        expect(bulkBar.querySelector('[data-bulk-action]').textContent).toBe('Bu alandaki resimleri yükle');
    });

    it('toggles auto mode and dims the manual slider track', () => {
        createEnvironment(`
            <div class="data-saver-control">
                <div class="data-saver-track-wrapper">
                    <input type="range" min="0" max="3" step="1" value="1" data-saver-slider class="perf-slider" />
                </div>
                <input type="checkbox" data-saver-auto-check />
                <span class="badge" data-saver-badge>Off</span>
            </div>
        `);

        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const autoCheck = document.querySelector('[data-saver-auto-check]');
        const trackWrap = document.querySelector('.data-saver-track-wrapper');

        autoCheck.checked = true;
        autoCheck.dispatchEvent(new window.Event('change', { bubbles: true }));

        expect(window.DataSaver.getConfiguredLevel()).toBe('auto');
        expect(trackWrap.classList.contains('is-disabled')).toBe(true);
    });

    it('renders side-by-side header card with lead, meta and status elements', () => {
        createEnvironment(`
            <div class="data-saver-control" data-data-saver-container id="test-ctrl">
                <div class="data-saver-header-card">
                    <div class="data-saver-header-card__lead">
                        <div class="data-saver-header-card__icon"><i class="fa-solid fa-gauge-high"></i></div>
                        <div class="data-saver-header-card__meta">
                            <div class="data-saver-header-card__title">Veri Tasarrufu</div>
                            <div class="data-saver-header-card__subtitle">Etkin Seviye</div>
                        </div>
                    </div>
                    <div class="data-saver-header-card__status">
                        <span class="badge badge--primary data-saver-badge" data-saver-badge>Kapalı</span>
                        <span class="badge badge--outline hidden data-saver-blocked-counter" data-saver-blocked-counter>0</span>
                    </div>
                </div>
            </div>
        `);

        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const headerCard = document.querySelector('.data-saver-header-card');
        expect(headerCard).not.toBeNull();
        expect(headerCard.querySelector('.data-saver-header-card__lead')).not.toBeNull();
        expect(headerCard.querySelector('.data-saver-header-card__icon')).not.toBeNull();
        expect(headerCard.querySelector('.data-saver-header-card__meta')).not.toBeNull();
        expect(headerCard.querySelector('.data-saver-header-card__title').textContent.trim()).toBe('Veri Tasarrufu');
        expect(headerCard.querySelector('.data-saver-header-card__subtitle').textContent.trim()).toBe('Etkin Seviye');
        expect(headerCard.querySelector('.data-saver-header-card__status')).not.toBeNull();
        expect(headerCard.querySelector('[data-saver-badge]').textContent.trim()).toBe('Kapalı');
    });
});
