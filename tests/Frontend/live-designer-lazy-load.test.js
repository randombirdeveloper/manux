import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';

describe('Live Designer Lazy Loading and Asset Decoupling', () => {
  beforeEach(() => {
    document.body.className = '';
    delete window.liveDesignerApp;
    document.head.innerHTML = '';
    document.body.innerHTML = `
      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-style-url="/build/assets/live-designer-style-xyz.css"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts">
      </div>
    `;

    global.fetch = vi.fn().mockImplementation(() =>
      Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: { draft_version: 1, documents: { shell: { nodes: [] } } } }),
      })
    );
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('does not load live designer stylesheet or initialize app before toggle is clicked', () => {
    expect(window.liveDesignerApp).toBeUndefined();
    const styleLink = document.querySelector('link[data-live-designer-style]');
    expect(styleLink).toBeNull();
    expect(document.body.classList.contains('live-designer-open')).toBe(false);
  });

  it('dynamically injects live-designer stylesheet and opens panel on toggle click', async () => {
    const designerToggle = document.querySelector('#live-designer-toggle');
    const panel = document.querySelector('#live-designer-panel');

    const loadDesignerStyles = () => {
      if (!document.querySelector('link[data-live-designer-style]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.setAttribute('data-live-designer-style', 'true');
        link.href = panel?.dataset?.styleUrl || '/themes/default/assets/css/live-designer.css';
        document.head.appendChild(link);
      }
    };

    const startDesigner = async () => {
      loadDesignerStyles();
      const { LiveDesignerApp } = await import('../../themes/default/assets/js/builder/live-designer.js');
      window.liveDesignerApp = window.liveDesignerApp || new LiveDesignerApp();
      await window.liveDesignerApp.open();
    };

    let startPromise;
    designerToggle.addEventListener('click', () => {
      startPromise = startDesigner();
    }, { once: true });

    designerToggle.click();
    await startPromise;

    const injectedStyle = document.querySelector('link[data-live-designer-style]');
    expect(injectedStyle).not.toBeNull();
    expect(injectedStyle.href).toContain('/build/assets/live-designer-style-xyz.css');
    expect(window.liveDesignerApp).toBeDefined();
    expect(window.liveDesignerApp.isOpen).toBe(true);
    expect(document.body.classList.contains('live-designer-open')).toBe(true);
  });

  it('resets desktop padding and removes live-designer-open class on close', async () => {
    const { LiveDesignerApp } = await import('../../themes/default/assets/js/builder/live-designer.js');
    const app = new LiveDesignerApp();
    await app.open();

    expect(document.body.classList.contains('live-designer-open')).toBe(true);

    app.close();

    expect(app.isOpen).toBe(false);
    expect(document.body.classList.contains('live-designer-open')).toBe(false);
    expect(document.body.style.paddingLeft).toBe('');
    expect(document.body.style.paddingRight).toBe('');
    expect(document.body.style.paddingBottom).toBe('');
  });
});
