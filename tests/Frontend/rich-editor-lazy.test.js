import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import '../../resources/assets/js/rich-editor-lazy.js';

describe('Rich Editor Lazy Loader', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.body.innerHTML = '';
    window.location.hash = '';
    delete window.initRichEditors;
    vi.restoreAllMocks();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('exposes activateLazyRichEditor on window', () => {
    expect(typeof window.activateLazyRichEditor).toBe('function');
  });

  it('activates lazy editor and appends script and style elements', async () => {
    const container = document.createElement('div');
    container.dataset.richEditorLazy = 'true';
    container.dataset.scriptUrl = '/custom/rich-editor.js';
    container.dataset.styleUrl = '/custom/rich-editor.css';
    container.dataset.loadingText = 'Loading...';

    const statusEl = document.createElement('div');
    statusEl.dataset.richEditorStatus = 'true';
    container.appendChild(statusEl);

    document.body.appendChild(container);

    let readyFired = false;
    container.addEventListener('rich-editor:ready', () => {
      readyFired = true;
    });

    const initMock = vi.fn();
    window.initRichEditors = initMock;

    const promise = window.activateLazyRichEditor(container);

    const script = document.querySelector('script[src="/custom/rich-editor.js"]');
    const link = document.querySelector('link[href="/custom/rich-editor.css"]');
    expect(script).not.toBeNull();
    expect(link).not.toBeNull();

    if (link.onload) {
      link.onload();
    }
    if (script.onload) {
      script.onload();
    }

    await promise;

    expect(container.dataset.richEditorLoaded).toBe('true');
    expect(container.dataset.richEditor).toBe('true');
    expect(initMock).toHaveBeenCalledWith(document.body);
    expect(readyFired).toBe(true);
  });

  it('handles activation failure and shows retry controls', async () => {
    const container = document.createElement('div');
    container.dataset.richEditorLazy = 'true';
    container.dataset.scriptUrl = '/failing/script.js';
    container.dataset.errorText = 'Load error';
    container.dataset.retryText = 'Try again';
    container.dataset.plainText = 'Plain mode';

    const statusEl = document.createElement('div');
    statusEl.dataset.richEditorStatus = 'true';
    container.appendChild(statusEl);

    document.body.appendChild(container);

    const promise = window.activateLazyRichEditor(container);
    const script = document.querySelector('script[src="/failing/script.js"]');
    expect(script).not.toBeNull();

    if (script.onerror) {
      script.onerror(new Error('Network error'));
    }

    await promise;

    expect(container.dataset.richEditorLoading).toBe('false');
    expect(container.dataset.richEditorLoaded).toBeUndefined();
    expect(statusEl.textContent).toContain('Load error');
  });

  it('triggers activation when custom event rich-editor:load is dispatched', () => {
    const container = document.createElement('div');
    container.dataset.richEditorLazy = 'true';
    container.dataset.scriptUrl = '/event-test/script.js';
    document.body.appendChild(container);

    window.dispatchEvent(new CustomEvent('rich-editor:load', { detail: { target: container } }));

    expect(container.dataset.richEditorLoading).toBe('true');
  });
});
