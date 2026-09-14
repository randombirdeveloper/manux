import { describe, it, expect, beforeEach, vi } from 'vitest';
import {
    initDebugToolbar,
    openPanel,
    closePanel,
    updateToolbarMetricsFromData,
    handleHtmxResponse,
    getStoredOpenState,
    setStoredOpenState,
} from '../../themes/default/assets/js/debug-toolbar.js';

describe('debug-toolbar', () => {
    function setupToolbarDom(hasMobileBar = false) {
        document.body.innerHTML = `
            ${hasMobileBar ? '<nav class="mobile-bottom-bar" style="display: flex; height: 56px;"></nav>' : ''}
            <div id="manux-debug-toolbar" class="debug-toolbar-container hidden" hidden data-debug-toolbar="true">
                <button type="button" id="debug-toolbar-trigger" class="debug-toolbar-trigger" aria-expanded="false" aria-controls="debug-toolbar-panel" aria-label="Debug">
                    <i class="fa-solid fa-bug debug-toolbar-trigger__icon"></i>
                    <span class="debug-toolbar-trigger__text">Debug</span>
                    <span id="debug-toolbar-badge" class="debug-toolbar-trigger__badge debug-toolbar-trigger__badge--success">0</span>
                </button>

                <div id="debug-toolbar-panel" class="debug-toolbar-panel" hidden role="region">
                    <div class="debug-toolbar-panel__header">
                        <span id="debug-toolbar-panel-title" class="debug-toolbar-panel__title">Debug Toolbar</span>
                        <button type="button" id="debug-toolbar-close" class="debug-toolbar-panel__close" data-action="close-debug-toolbar" aria-label="Close">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <div class="debug-toolbar-panel__content">
                        <div class="debug-toolbar-panel__row">
                            <span class="debug-toolbar-panel__label">Request Time</span>
                            <span class="debug-toolbar-panel__value" data-debug-field="duration">12.5 ms</span>
                        </div>
                        <div class="debug-toolbar-panel__row">
                            <span class="debug-toolbar-panel__label">Memory Usage</span>
                            <span class="debug-toolbar-panel__value" data-debug-field="memory">8.2 MB</span>
                        </div>
                        <div class="debug-toolbar-panel__row">
                            <span class="debug-toolbar-panel__label">Queries</span>
                            <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--success" data-debug-field="queries">0 (0 ms)</span>
                        </div>
                        <div class="debug-toolbar-panel__row debug-toolbar-panel__row--slow hidden" data-debug-row="slow" hidden>
                            <span class="debug-toolbar-panel__label">Slow Queries</span>
                            <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--warning" data-debug-field="slow-queries">0</span>
                        </div>
                        <div class="debug-toolbar-panel__row debug-toolbar-panel__row--nplusone hidden" data-debug-row="nplusone" hidden>
                            <span class="debug-toolbar-panel__label">N+1</span>
                            <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--danger" data-debug-field="nplusone">0</span>
                        </div>
                        <div class="debug-toolbar-panel__row">
                            <span class="debug-toolbar-panel__label">Route</span>
                            <span class="debug-toolbar-panel__value debug-toolbar-panel__value--route" data-debug-field="route" title="GET /forum">GET /forum</span>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    beforeEach(() => {
        window.sessionStorage.clear();
        setStoredOpenState(false);
        setupToolbarDom(false);
    });

    it('initializes with trigger button visible and panel hidden by default', () => {
        const toolbar = document.getElementById('manux-debug-toolbar');
        const trigger = document.getElementById('debug-toolbar-trigger');
        const panel = document.getElementById('debug-toolbar-panel');

        initDebugToolbar();

        expect(toolbar.hasAttribute('hidden')).toBe(false);
        expect(toolbar.classList.contains('hidden')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(panel.classList.contains('hidden')).toBe(true);
    });

    it('opens panel when trigger button is clicked and closes on second click', () => {
        initDebugToolbar();

        const trigger = document.getElementById('debug-toolbar-trigger');
        const panel = document.getElementById('debug-toolbar-panel');

        trigger.click();

        expect(panel.hasAttribute('hidden')).toBe(false);
        expect(panel.classList.contains('hidden')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');
        expect(window.sessionStorage.getItem('manux_debug_toolbar_open')).toBe('true');

        trigger.click();

        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(panel.classList.contains('hidden')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        expect(window.sessionStorage.getItem('manux_debug_toolbar_open')).toBe('false');
    });

    it('closes panel and returns focus to trigger when close button is clicked', () => {
        initDebugToolbar();

        const trigger = document.getElementById('debug-toolbar-trigger');
        const panel = document.getElementById('debug-toolbar-panel');
        const closeBtn = document.getElementById('debug-toolbar-close');

        const focusSpy = vi.spyOn(trigger, 'focus');

        trigger.click();
        expect(panel.hasAttribute('hidden')).toBe(false);

        closeBtn.click();

        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        expect(window.sessionStorage.getItem('manux_debug_toolbar_open')).toBe('false');
        expect(focusSpy).toHaveBeenCalledTimes(1);
    });

    it('closes panel and returns focus when Escape key is pressed', () => {
        initDebugToolbar();

        const trigger = document.getElementById('debug-toolbar-trigger');
        const panel = document.getElementById('debug-toolbar-panel');
        const focusSpy = vi.spyOn(trigger, 'focus');

        trigger.click();
        expect(panel.hasAttribute('hidden')).toBe(false);

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

        expect(panel.hasAttribute('hidden')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        expect(focusSpy).toHaveBeenCalledTimes(1);
    });

    it('restores open state from sessionStorage on page load', () => {
        window.sessionStorage.setItem('manux_debug_toolbar_open', 'true');

        initDebugToolbar();

        const trigger = document.getElementById('debug-toolbar-trigger');
        const panel = document.getElementById('debug-toolbar-panel');

        expect(panel.hasAttribute('hidden')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');
    });

    it('handles restricted sessionStorage without throwing exceptions', () => {
        const setItemSpy = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
            throw new Error('QuotaExceededError or SecurityError');
        });
        const getItemSpy = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
            throw new Error('SecurityError');
        });

        expect(() => {
            initDebugToolbar();
            const trigger = document.getElementById('debug-toolbar-trigger');
            trigger.click();
            trigger.click();
        }).not.toThrow();

        setItemSpy.mockRestore();
        getItemSpy.mockRestore();
    });

    it('applies mobile bottom bar offset only when mobile bar exists', () => {
        setupToolbarDom(true);
        initDebugToolbar();

        const toolbar = document.getElementById('manux-debug-toolbar');
        expect(toolbar.classList.contains('has-mobile-bottom-bar')).toBe(true);

        setupToolbarDom(false);
        initDebugToolbar();

        const toolbarWithoutBar = document.getElementById('manux-debug-toolbar');
        expect(toolbarWithoutBar.classList.contains('has-mobile-bottom-bar')).toBe(false);
    });

    it('updates metrics dynamically when receiving X-Debug-Toolbar header via HTMX event', () => {
        initDebugToolbar();

        const mockMetrics = {
            duration: 45.2,
            peak_memory: 14.8,
            query_count: 5,
            query_duration: 11.2,
            slow_query_count: 1,
            n_plus_one_count: 2,
            method: 'POST',
            path: '/threads/reply',
            is_poll: false,
        };

        const event = new CustomEvent('htmx:afterOnLoad', {
            detail: {
                xhr: {
                    getResponseHeader: (headerName) => {
                        if (headerName.toLowerCase() === 'x-debug-toolbar') {
                            return JSON.stringify(mockMetrics);
                        }
                        return null;
                    },
                },
            },
        });

        document.dispatchEvent(event);

        const durationEl = document.querySelector('[data-debug-field="duration"]');
        const memoryEl = document.querySelector('[data-debug-field="memory"]');
        const queriesEl = document.querySelector('[data-debug-field="queries"]');
        const triggerBadge = document.getElementById('debug-toolbar-badge');
        const slowRow = document.querySelector('[data-debug-row="slow"]');
        const slowBadge = document.querySelector('[data-debug-field="slow-queries"]');
        const nPlusOneRow = document.querySelector('[data-debug-row="nplusone"]');
        const nPlusOneBadge = document.querySelector('[data-debug-field="nplusone"]');
        const routeEl = document.querySelector('[data-debug-field="route"]');

        expect(durationEl.textContent).toBe('45.2 ms');
        expect(memoryEl.textContent).toBe('14.8 MB');
        expect(queriesEl.textContent).toBe('5 (11.2 ms)');
        expect(triggerBadge.textContent).toBe('5');
        expect(triggerBadge.classList.contains('debug-toolbar-trigger__badge--info')).toBe(true);

        expect(slowRow.hasAttribute('hidden')).toBe(false);
        expect(slowBadge.textContent).toBe('1');

        expect(nPlusOneRow.hasAttribute('hidden')).toBe(false);
        expect(nPlusOneBadge.textContent).toBe('2');

        expect(routeEl.textContent).toBe('POST /threads/reply');
    });

    it('ignores metric updates from background polling requests', () => {
        initDebugToolbar();

        const durationEl = document.querySelector('[data-debug-field="duration"]');
        const initialDuration = durationEl.textContent;

        const pollMetrics = {
            duration: 2.1,
            peak_memory: 3.5,
            query_count: 1,
            query_duration: 0.5,
            slow_query_count: 0,
            n_plus_one_count: 0,
            method: 'GET',
            path: '/notifications/unread-count',
            is_poll: true,
        };

        const event = new CustomEvent('htmx:afterOnLoad', {
            detail: {
                xhr: {
                    getResponseHeader: (headerName) => {
                        if (headerName.toLowerCase() === 'x-debug-toolbar') {
                            return JSON.stringify(pollMetrics);
                        }
                        return null;
                    },
                },
            },
        });

        document.dispatchEvent(event);

        expect(durationEl.textContent).toBe(initialDuration);
    });
});
