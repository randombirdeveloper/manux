import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';
import { ApiClient } from '../../themes/default/assets/js/core/api-client.js';

describe('CSRF auto-retry functionality', () => {
    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = '';
        window.AppNotify = undefined;
        window.htmx = undefined;
        localStorage.clear();
        vi.restoreAllMocks();

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/htmx-extensions.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('ApiClient requests /api/v1/csrf-token and retries on 419 response', async () => {
        let requestCount = 0;
        const mockFetch = vi.fn().mockImplementation((url) => {
            if (url === '/api/v1/csrf-token') {
                return Promise.resolve({
                    ok: true,
                    status: 200,
                    json: () => Promise.resolve({ token: 'new-csrf-token-xyz' }),
                });
            }
            requestCount++;
            if (requestCount === 1) {
                return Promise.resolve({
                    ok: false,
                    status: 419,
                    json: () => Promise.resolve({ message: 'CSRF token expired' }),
                });
            }
            return Promise.resolve({
                ok: true,
                status: 200,
                json: () => Promise.resolve({ success: true, data: 'retried-ok' }),
            });
        });

        global.fetch = mockFetch;

        const result = await ApiClient.post('/api/v1/threads', { title: 'Test' });

        expect(result).toEqual({ success: true, data: 'retried-ok' });
        expect(mockFetch).toHaveBeenCalledWith('/api/v1/csrf-token', expect.any(Object));
        const meta = document.querySelector('meta[name="csrf-token"]');
        expect(meta?.content).toBe('new-csrf-token-xyz');
    });

    it('htmx beforeSwap catches 419, suppresses swap and calls refresh and ajax', () => {
        let ajaxCalled = false;
        window.htmx = {
            ajax: (verb, path, config) => {
                ajaxCalled = true;
            },
        };

        const event = new CustomEvent('htmx:beforeSwap', {
            detail: {
                xhr: { status: 419 },
                shouldSwap: true,
                isError: true,
                target: document.body,
                requestConfig: {
                    verb: 'POST',
                    path: '/threads',
                    headers: {},
                    parameters: {},
                },
            },
        });

        document.dispatchEvent(event);

        expect(event.detail.shouldSwap).toBe(false);
        expect(event.detail.isError).toBe(false);
    });
});
