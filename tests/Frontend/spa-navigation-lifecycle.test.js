import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';

describe('SPA Navigation Engine Lifecycle', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <main id="main-content">
        <a id="nav-link" href="/threads/sample-discussion">Go to Thread</a>
        <div id="content">Old Page Content</div>
      </main>
    `;
    window.scrollTo = vi.fn();
    delete window.__spaEngineInitialized;
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('dispatches before-swap and after-swap events during navigation', async () => {
    const beforeSwapSpy = vi.fn();
    const afterSwapSpy = vi.fn();

    window.addEventListener('spa:before-swap', beforeSwapSpy);
    window.addEventListener('spa:after-swap', afterSwapSpy);

    const mockHtml = `
      <html>
        <head><title>New Thread Title</title></head>
        <body>
          <main id="main-content">
            <div id="content">New Thread Content</div>
          </main>
        </body>
      </html>
    `;

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      text: () => Promise.resolve(mockHtml),
    });

    await import('../../public/assets/js/spa-navigation.js');
    document.dispatchEvent(new Event('DOMContentLoaded'));

    const link = document.getElementById('nav-link');
    link.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(beforeSwapSpy).toHaveBeenCalled();
    await new Promise((r) => setTimeout(r, 50));

    expect(afterSwapSpy).toHaveBeenCalled();
    expect(document.title).toBe('New Thread Title');
    expect(document.getElementById('content').textContent).toBe('New Thread Content');
  });
});
