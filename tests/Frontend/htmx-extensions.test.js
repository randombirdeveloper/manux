import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';
import { htmxEvent, makeCtx } from './helpers/htmx-ctx.js';

const addLiveConfig = () => {
  const config = document.createElement('div');
  config.setAttribute('data-live-config', '');
  config.dataset.requestFailed = 'Request failed error';
  config.dataset.csrfFailed = 'Session expired';
  config.dataset.errorTitle = 'Error';
  document.body.appendChild(config);
};

const flushPromises = () => new Promise((resolve) => setTimeout(resolve, 0));

describe('htmx-extensions', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.body.innerHTML = '<main id="main-content"></main>';
    window.AppNotify = undefined;
    window.htmx = undefined;
    vi.restoreAllMocks();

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

    const ctx = makeCtx({ method: 'POST' });
    document.dispatchEvent(htmxEvent('htmx:config:request', ctx));

    expect(ctx.request.headers['X-CSRF-Token']).toBe('test-token-123');
  });

  it('handles htmx:response:error and calls AppNotify', () => {
    let notified = null;
    window.AppNotify = {
      error: (msg, title) => {
        notified = { msg, title };
      },
    };
    addLiveConfig();

    document.dispatchEvent(htmxEvent('htmx:response:error', makeCtx({ method: 'POST', status: 500 })));

    expect(notified).toEqual({ msg: 'Request failed error', title: 'Error' });
  });

  it('does not report a 419 response as a generic request failure', () => {
    window.AppNotify = { error: vi.fn(), warning: vi.fn() };
    addLiveConfig();

    document.dispatchEvent(htmxEvent('htmx:response:error', makeCtx({ method: 'POST', status: 419 })));

    expect(window.AppNotify.error).not.toHaveBeenCalled();
  });

  it('suppresses the swap of a 419 response, refreshes the token and retries once', async () => {
    window.htmx = { ajax: vi.fn() };
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve({ token: 'fresh-token' }),
    });

    const ctx = makeCtx({ method: 'POST', status: 419, url: '/threads' });
    ctx.request.body = new URLSearchParams({ title: 'Hello' });
    const event = htmxEvent('htmx:after:request', ctx);

    document.dispatchEvent(event);
    await flushPromises();

    expect(event.defaultPrevented).toBe(true);
    expect(document.querySelector('meta[name="csrf-token"]').content).toBe('fresh-token');
    expect(window.htmx.ajax).toHaveBeenCalledTimes(1);
    expect(window.htmx.ajax).toHaveBeenCalledWith('POST', '/threads', expect.objectContaining({
      target: ctx.target,
      values: { title: 'Hello' },
      headers: { 'X-CSRF-Token': 'fresh-token', 'X-CSRF-Retry': '1' },
    }));
  });

  it('does not retry a request that already carried the retry marker and warns the user', async () => {
    window.htmx = { ajax: vi.fn() };
    window.AppNotify = { warning: vi.fn() };
    global.fetch = vi.fn();
    addLiveConfig();

    const ctx = makeCtx({ method: 'POST', status: 419, url: '/threads', headers: { 'X-CSRF-Retry': '1' } });
    const event = htmxEvent('htmx:after:request', ctx);

    document.dispatchEvent(event);
    await flushPromises();

    expect(event.defaultPrevented).toBe(true);
    expect(global.fetch).not.toHaveBeenCalled();
    expect(window.htmx.ajax).not.toHaveBeenCalled();
    expect(window.AppNotify.warning).toHaveBeenCalledWith('Session expired', 'Error');
  });

  it('warns the user when the token cannot be refreshed', async () => {
    window.htmx = { ajax: vi.fn() };
    window.AppNotify = { warning: vi.fn() };
    global.fetch = vi.fn().mockResolvedValue({ ok: false });
    addLiveConfig();

    document.dispatchEvent(htmxEvent('htmx:after:request', makeCtx({ method: 'POST', status: 419, url: '/threads' })));
    await flushPromises();

    expect(window.htmx.ajax).not.toHaveBeenCalled();
    expect(window.AppNotify.warning).toHaveBeenCalledWith('Session expired', 'Error');
  });
});
