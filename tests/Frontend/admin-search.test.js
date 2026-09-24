import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('Admin Command Palette Search', () => {
    let fetchMock;
    let scriptContent;

    beforeEach(() => {
        vi.useFakeTimers();
        Element.prototype.scrollIntoView = vi.fn();

        document.head.innerHTML = `
            <meta name="csrf-token" content="test-token" />
        `;
        document.body.innerHTML = `
            <button id="admin-search-trigger" aria-haspopup="dialog" aria-expanded="false">
                <span>Ara...</span>
                <kbd>⌘K</kbd>
            </button>
            <div id="admin-search-modal" class="admin-search-backdrop" hidden
                 data-search-url="/admin/search/live"
                 data-all="Hepsi"
                 data-tools="Araçlar"
                 data-members="Üyeler"
                 data-topics="Konular"
                 data-categories="Kategoriler"
                 data-roles="Roller"
                 data-close="Kapat">
                <div class="admin-search-card" role="dialog" aria-modal="true">
                    <div class="admin-search-header">
                        <input id="admin-search-input" type="text" autocomplete="off" />
                        <button type="button" id="admin-search-close">✕</button>
                    </div>
                    <div class="admin-search-filters">
                        <button type="button" class="admin-search-filter is-active" data-filter="all">Hepsi</button>
                        <button type="button" class="admin-search-filter" data-filter="tools">Araçlar</button>
                        <button type="button" class="admin-search-filter" data-filter="members">Üyeler</button>
                        <button type="button" class="admin-search-filter" data-filter="categories">Kategoriler</button>
                        <button type="button" class="admin-search-filter" data-filter="roles">Roller</button>
                    </div>
                    <div id="global-search-results" class="admin-search-body"></div>
                    <div class="admin-search-footer">
                        <button type="button" id="admin-search-footer-close">Kapat</button>
                    </div>
                </div>
            </div>
            <div data-swal-config
                 data-searching="Aranıyor..."
                 data-search-failed="Arama başarısız oldu."
                 data-search-no-results="Sonuç bulunamadı."></div>
        `;

        fetchMock = vi.fn().mockImplementation((url) => {
            const parsedUrl = new URL(url, 'http://localhost');
            const q = parsedUrl.searchParams.get('q') || '';

            if (q === '') {
                return Promise.resolve({
                    ok: true,
                    json: () => Promise.resolve({
                        data: [
                            { title: 'Genel Ayarlar', url: '/admin/settings', icon: 'fa-cog', type: 'tools', type_label: 'Araçlar' },
                            { title: 'Üye Yönetimi', url: '/admin/users', icon: 'fa-users', type: 'members', type_label: 'Üyeler' },
                            { title: 'Kategori Listesi', url: '/admin/categories', icon: 'fa-folder', type: 'categories', type_label: 'Kategoriler' },
                            { title: 'Rol Yetkileri', url: '/admin/roles', icon: 'fa-shield', type: 'roles', type_label: 'Roller' }
                        ]
                    })
                });
            }

            if (q === 'admin') {
                return Promise.resolve({
                    ok: true,
                    json: () => Promise.resolve({
                        data: [
                            { title: 'Admin User', url: '/admin/users/1', icon: 'fa-user', type: 'members', type_label: 'Üyeler' }
                        ]
                    })
                });
            }

            if (q === 'error') {
                return Promise.resolve({
                    ok: false,
                    status: 500
                });
            }

            return Promise.resolve({
                ok: true,
                json: () => Promise.resolve({ data: [] })
            });
        });

        global.fetch = fetchMock;

        if (!scriptContent) {
            scriptContent = fs.readFileSync(
                path.resolve(__dirname, '../../resources/assets/js/admin-search.js'),
                'utf-8'
            );
        }
        new Function(scriptContent)();
    });

    afterEach(() => {
        if (typeof window._adminSearchCleanup === 'function') {
            window._adminSearchCleanup();
        }
        vi.clearAllTimers();
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('opens modal on trigger click, focuses input, and fetches quick tools on empty query', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        const modal = document.getElementById('admin-search-modal');

        expect(modal.hidden).toBe(true);

        trigger.click();

        expect(modal.hidden).toBe(false);
        expect(modal.classList.contains('is-open')).toBe(true);
        expect(document.body.classList.contains('admin-scroll-locked')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');

        await vi.runAllTimersAsync();

        const resultsContainer = document.getElementById('global-search-results');
        const items = resultsContainer.querySelectorAll('.admin-search-item');
        expect(items.length).toBe(4);
    });

    it('closes modal when close button is clicked and returns scroll lock', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        const modal = document.getElementById('admin-search-modal');
        const closeBtn = document.getElementById('admin-search-close');

        trigger.click();
        expect(modal.hidden).toBe(false);

        closeBtn.click();
        expect(modal.hidden).toBe(true);
        expect(modal.classList.contains('is-open')).toBe(false);
        expect(document.body.classList.contains('admin-scroll-locked')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
    });

    it('closes modal when backdrop is clicked', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        const modal = document.getElementById('admin-search-modal');

        trigger.click();
        expect(modal.hidden).toBe(false);

        modal.dispatchEvent(new MouseEvent('click', { bubbles: true }));
        expect(modal.hidden).toBe(true);
        expect(modal.classList.contains('is-open')).toBe(false);
    });

    it('restores focus to previous element when modal is closed', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        const modal = document.getElementById('admin-search-modal');
        const footerClose = document.getElementById('admin-search-footer-close');

        trigger.focus();
        trigger.click();
        expect(modal.hidden).toBe(false);

        footerClose.click();
        expect(modal.hidden).toBe(true);
        expect(document.activeElement).toBe(trigger);
    });

    it('toggles modal using Ctrl+K and closes via Escape key', async () => {
        const modal = document.getElementById('admin-search-modal');

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true }));
        expect(modal.hidden).toBe(false);
        expect(modal.classList.contains('is-open')).toBe(true);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        expect(modal.hidden).toBe(true);
        expect(modal.classList.contains('is-open')).toBe(false);
    });

    it('filters search results by category tabs', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        trigger.click();
        await vi.runAllTimersAsync();

        const resultsContainer = document.getElementById('global-search-results');
        expect(resultsContainer.querySelectorAll('.admin-search-item').length).toBe(4);

        const toolsTab = document.querySelector('.admin-search-filter[data-filter="tools"]');
        toolsTab.click();

        const filteredItems = resultsContainer.querySelectorAll('.admin-search-item');
        expect(filteredItems.length).toBe(1);
        expect(filteredItems[0].textContent).toContain('Genel Ayarlar');
    });

    it('debounces live search input and shows results for 2+ characters', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        trigger.click();
        await vi.runAllTimersAsync();

        expect(fetchMock).toHaveBeenCalledTimes(1);

        const input = document.getElementById('admin-search-input');
        input.value = 'a';
        input.dispatchEvent(new Event('input', { bubbles: true }));

        expect(fetchMock).toHaveBeenCalledTimes(1);

        input.value = 'admin';
        input.dispatchEvent(new Event('input', { bubbles: true }));

        vi.advanceTimersByTime(100);
        expect(fetchMock).toHaveBeenCalledTimes(1);

        vi.advanceTimersByTime(150);
        await vi.runAllTimersAsync();

        expect(fetchMock).toHaveBeenCalledTimes(2);

        const resultsContainer = document.getElementById('global-search-results');
        const items = resultsContainer.querySelectorAll('.admin-search-item');
        expect(items.length).toBe(1);
        expect(items[0].textContent).toContain('Admin User');
    });

    it('displays error status when network search fails', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        trigger.click();
        await vi.runAllTimersAsync();

        const input = document.getElementById('admin-search-input');
        input.value = 'error';
        input.dispatchEvent(new Event('input', { bubbles: true }));

        vi.advanceTimersByTime(250);
        await vi.runAllTimersAsync();

        const resultsContainer = document.getElementById('global-search-results');
        const statusEl = resultsContainer.querySelector('.admin-search-status--error');
        expect(statusEl).not.toBeNull();
        expect(statusEl.textContent).toBe('Arama başarısız oldu.');
    });

    it('navigates through search items with ArrowDown and ArrowUp keys', async () => {
        const trigger = document.getElementById('admin-search-trigger');
        trigger.click();
        await vi.runAllTimersAsync();

        const resultsContainer = document.getElementById('global-search-results');
        const items = resultsContainer.querySelectorAll('.admin-search-item');
        expect(items[0].classList.contains('active-keyboard-item')).toBe(true);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        expect(items[1].classList.contains('active-keyboard-item')).toBe(true);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
        expect(items[2].classList.contains('active-keyboard-item')).toBe(true);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true }));
        expect(items[1].classList.contains('active-keyboard-item')).toBe(true);
    });
});
