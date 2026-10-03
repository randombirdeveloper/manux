import { afterEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('DataSaver blocked media indicator', () => {
    const source = readFileSync(resolve(__dirname, '../../public/assets/js/data-saver.js'), 'utf8');

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('shows translated title, full blocked count and load action', () => {
        const dom = new JSDOM(`<!doctype html><html><body>
            <div data-data-saver-container
                 data-bulk-title="Veri Tasarrufu"
                 data-blocked-template=":count medya engellendi"
                 data-load-page-media="Bu alandaki resimleri yükle">
                <span data-saver-blocked-counter data-template=":count medya engellendi" class="hidden"></span>
            </div>
            <main><div class="site-container"><div class="post-content">
                <img src="https://example.test/one.jpg" alt="Bir" />
                <img src="https://example.test/two.jpg" alt="İki" />
            </div></div></main>
            <footer class="site-footer">
                <img data-src="https://example.test/footer.jpg" alt="Footer" />
            </footer>
        </body></html>`, {
            url: 'https://example.test',
            runScripts: 'outside-only',
            virtualConsole: new VirtualConsole(),
        });

        const storage = new Map([['data_saver_level', 'high']]);
        Object.defineProperty(dom.window, 'localStorage', {
            value: {
                getItem: vi.fn((key) => storage.get(key) || null),
                setItem: vi.fn((key, value) => storage.set(key, String(value))),
            },
            configurable: true,
        });

        dom.window.eval(source);
        dom.window.document.dispatchEvent(new dom.window.Event('DOMContentLoaded'));

        const indicator = dom.window.document.querySelector('main .data-saver-region-bar');
        const footerIndicator = dom.window.document.querySelector('footer .data-saver-region-bar');
        expect(indicator).not.toBeNull();
        expect(footerIndicator).not.toBeNull();
        expect(dom.window.document.querySelectorAll('.data-saver-region-bar')).toHaveLength(2);
        expect(indicator.querySelector('[data-bulk-title]').textContent).toBe('Veri Tasarrufu');
        expect(indicator.querySelector('[data-bulk-message]').textContent).toBe('2 medya engellendi');
        expect(indicator.querySelector('[data-bulk-action]').textContent).toBe('Bu alandaki resimleri yükle');
        expect(footerIndicator.querySelector('[data-bulk-message]').textContent).toBe('1 medya engellendi');
        expect(footerIndicator.querySelector('[data-bulk-action]').textContent).toBe('Bu alandaki resimleri yükle');
    });
});
