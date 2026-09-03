import { describe, it, expect, beforeEach } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('htmx-extensions', () => {
    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = '';
        window.AppNotify = undefined;

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/htmx-extensions.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('attaches CSRF token to outgoing HTMX request headers', () => {
        const meta = document.createElement('meta');
        meta.name = 'csrf-token';
        meta.content = 'test-token-123';
        document.head.appendChild(meta);

        const event = new CustomEvent('htmx:configRequest', {
            detail: {
                headers: {},
            },
        });

        document.dispatchEvent(event);

        expect(event.detail.headers['X-CSRF-Token']).toBe('test-token-123');
    });

    it('handles htmx:responseError and calls AppNotify', () => {
        let notified = null;
        window.AppNotify = {
            error: (msg, title) => {
                notified = { msg, title };
            },
        };

        const config = document.createElement('div');
        config.setAttribute('data-live-config', '');
        config.dataset.requestFailed = 'Request failed error';
        config.dataset.errorTitle = 'Error';
        document.body.appendChild(config);

        const event = new CustomEvent('htmx:responseError', {
            detail: { status: 500 },
        });

        document.dispatchEvent(event);

        expect(notified).toEqual({
            msg: 'Request failed error',
            title: 'Error',
        });
    });
});
