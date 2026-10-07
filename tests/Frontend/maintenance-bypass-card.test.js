import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('Maintenance Bypass Card Interaction', () => {
    const maintenanceJsSource = readFileSync(
        resolve(__dirname, '../../themes/default/assets/js/pages/maintenance.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;
    let fetchMock;

    beforeEach(() => {
        fetchMock = vi.fn();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('proceed button sends bypass request with remember=true and sets always cookie', async () => {
        fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                data: {
                    bypassed: true,
                    remember: true,
                    redirect: '/custom-url'
                },
                bypassed: true,
                redirect: '/custom-url'
            })
        });

        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-accent="crimson" data-preview="false">
            <head>
                <meta name="csrf-token" content="mock-csrf-token-12345">
            </head>
            <body class="maintenance-body">
                <aside id="bypass-prompt-card" class="bypass-floating-card" data-bypass-url="/api/v1/maintenance/bypass">
                    <div class="bypass-card-inner">
                        <button type="button" id="btn-dismiss-bypass">✕</button>
                        <input type="checkbox" id="bypass-remember-check">
                        <button type="button" id="btn-proceed-site">Devam Et</button>
                        <button type="button" id="btn-stay-maintenance">Kal</button>
                    </div>
                </aside>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        window.fetch = fetchMock;

        window.eval(maintenanceJsSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const rememberCheck = document.getElementById('bypass-remember-check');
        const btnProceed = document.getElementById('btn-proceed-site');

        rememberCheck.checked = true;
        btnProceed.dispatchEvent(new window.Event('click', { bubbles: true, cancelable: true }));

        await new Promise((r) => setTimeout(r, 50));

        expect(fetchMock).toHaveBeenCalledWith('/api/v1/maintenance/bypass', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': 'mock-csrf-token-12345',
                Accept: 'application/json'
            },
            body: JSON.stringify({ remember: true })
        });

        expect(document.cookie).toContain('maintenance_bypass=always');
    });

    it('proceed button sends bypass request with remember=false and sets session cookie', async () => {
        fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                data: {
                    bypassed: true,
                    remember: false,
                    redirect: '/'
                }
            })
        });

        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-accent="crimson" data-preview="false">
            <head>
                <meta name="csrf-token" content="token-abc">
            </head>
            <body class="maintenance-body">
                <aside id="bypass-prompt-card" class="bypass-floating-card" data-bypass-url="/api/v1/maintenance/bypass">
                    <div class="bypass-card-inner">
                        <button type="button" id="btn-dismiss-bypass">✕</button>
                        <input type="checkbox" id="bypass-remember-check">
                        <button type="button" id="btn-proceed-site">Devam Et</button>
                        <button type="button" id="btn-stay-maintenance">Kal</button>
                    </div>
                </aside>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        window.fetch = fetchMock;

        window.eval(maintenanceJsSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const rememberCheck = document.getElementById('bypass-remember-check');
        const btnProceed = document.getElementById('btn-proceed-site');

        rememberCheck.checked = false;
        btnProceed.dispatchEvent(new window.Event('click', { bubbles: true, cancelable: true }));

        await new Promise((r) => setTimeout(r, 50));

        expect(fetchMock).toHaveBeenCalledWith('/api/v1/maintenance/bypass', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': 'token-abc',
                Accept: 'application/json'
            },
            body: JSON.stringify({ remember: false })
        });

        expect(document.cookie).toContain('maintenance_bypass=session');
    });

    it('stay button and dismiss button hide the bypass prompt card', () => {
        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-accent="crimson" data-preview="false">
            <head>
                <meta name="csrf-token" content="token-abc">
            </head>
            <body class="maintenance-body">
                <aside id="bypass-prompt-card" class="bypass-floating-card">
                    <button type="button" id="btn-dismiss-bypass">✕</button>
                    <button type="button" id="btn-stay-maintenance">Kal</button>
                </aside>
            </body>
            </html>
        `;

        dom = new JSDOM(html, { url: 'https://forum.example.test/', runScripts: 'outside-only' });
        window = dom.window;
        document = window.document;
        window.eval(maintenanceJsSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const card = document.getElementById('bypass-prompt-card');
        const btnStay = document.getElementById('btn-stay-maintenance');
        expect(card.style.display).not.toBe('none');

        btnStay.dispatchEvent(new window.Event('click', { bubbles: true, cancelable: true }));
        expect(card.style.display).toBe('none');

        card.style.display = '';
        const btnDismiss = document.getElementById('btn-dismiss-bypass');
        btnDismiss.dispatchEvent(new window.Event('click', { bubbles: true, cancelable: true }));
        expect(card.style.display).toBe('none');
    });

    it('recheck button triggers status endpoint and fetches status', async () => {
        fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                success: true,
                data: {
                    status: 'off'
                }
            })
        });

        const html = `
            <!doctype html>
            <html data-theme="dark" data-theme-accent="crimson" data-preview="false">
            <body data-maintenance-status-url="/api/v1/maintenance/status">
                <button type="button" id="btn-recheck-status">Recheck</button>
            </body>
            </html>
        `;

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/',
            runScripts: 'outside-only',
        });
        window = dom.window;
        document = window.document;
        window.fetch = fetchMock;

        window.eval(maintenanceJsSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));

        const recheckBtn = document.getElementById('btn-recheck-status');
        recheckBtn.dispatchEvent(new window.Event('click', { bubbles: true, cancelable: true }));

        await new Promise((r) => setTimeout(r, 50));

        expect(fetchMock).toHaveBeenCalledWith('/api/v1/maintenance/status', {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
    });
});
