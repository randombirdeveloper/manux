import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Drag Isolation and Conflict Prevention', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <header id="site-header" data-shell-section="shell-header">
        <div class="site-header__inner">
          <div class="site-header__brand">Brand</div>
          <nav class="site-header__nav">Nav</nav>
        </div>
      </header>
      <main id="main-content" data-shell-section="shell-main">
        <section class="builder-section" data-builder-section="sec-1">
          <div class="builder-column" data-shell-container="col-1">
            <div class="builder-widget-wrapper" data-shell-widget="w-1">Widget 1</div>
          </div>
        </section>
      </main>
      <div id="stats" data-shell-section="shell-stats">Stats</div>
      <footer id="site-footer" data-shell-section="shell-footer">
        <div class="site-footer__grid" data-shell-container="footer-columns">
          <div class="site-footer__col" data-shell-col="brand">Brand Col</div>
        </div>
      </footer>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-can-category="true"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts"
           data-categories-url="/api/v1/categories"
           data-i18n='{"section_header":"Header","section_main":"Ana İçerik","section_stats":"İstatistikler","section_footer":"Alt Bilgi","drag_section":"Bölüm Taşı"}'>
        <div class="live-designer-panel__header">
          <button type="button" id="btn-designer-dock" class="live-designer-panel__dock"></button>
          <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
        </div>
        <div id="designer-tree-container"></div>
        <div id="designer-catalog-list"></div>
        <div id="designer-category-tree"></div>
        <button id="btn-designer-preview"></button>
        <button id="btn-designer-publish"></button>
        <button id="btn-designer-undo"></button>
        <button id="btn-designer-redo"></button>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url, opts) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          json: () => Promise.resolve({ data: [] }),
        });
      }
      if (url.includes('/drafts') && (!opts || !opts.method || opts.method === 'GET')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: {
              id: 1,
              draft_version: 1,
              documents: {
                shell: {
                  nodes: [
                    { id: 'shell-header', role: 'header', type: 'container', children: [] },
                    { id: 'shell-main', role: 'main', type: 'container', children: [] },
                    { id: 'shell-stats', role: 'stats', type: 'container', children: [] },
                    { id: 'shell-footer', role: 'footer', type: 'container', children: [] },
                  ],
                },
              },
            },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });
  });

  afterEach(() => {
    if (app) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('injects section handles into all shell sections with localized names', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const sections = document.querySelectorAll('[data-shell-section]');
    expect(sections.length).toBe(4);

    sections.forEach((sec) => {
      const handle = sec.querySelector(':scope > .section-drag-handle');
      expect(handle).not.toBeNull();
      expect(handle.innerHTML).toContain('fa-arrows-up-down-left-right');
    });

    const headerHandle = document.querySelector('#site-header > .section-drag-handle');
    expect(headerHandle.textContent).toContain('Header');

    const mainHandle = document.querySelector('#main-content > .section-drag-handle');
    expect(mainHandle.textContent).toContain('Ana İçerik');

    const statsHandle = document.querySelector('#stats > .section-drag-handle');
    expect(statsHandle.textContent).toContain('İstatistikler');

    const footerHandle = document.querySelector('#site-footer > .section-drag-handle');
    expect(footerHandle.textContent).toContain('Alt Bilgi');
  });

  it('allows events to bubble to sortable container while maintaining handle separation', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const widget = document.querySelector('.builder-widget-wrapper');
    const handle = widget.querySelector('.builder-drag-handle');
    expect(handle).not.toBeNull();

    let containerReceivedEvent = false;
    const container = document.querySelector('[data-shell-container="col-1"]');
    container.addEventListener('pointerdown', () => {
      containerReceivedEvent = true;
    });

    const pointerEvent = new Event('pointerdown', { bubbles: true, cancelable: true });
    handle.dispatchEvent(pointerEvent);

    expect(containerReceivedEvent).toBe(true);

    const sectionHandle = document.querySelector('#site-header > .section-drag-handle');
    expect(handle.matches('.section-drag-handle')).toBe(false);
    expect(sectionHandle.matches('.builder-drag-handle')).toBe(false);
  });

  it('removes all section and builder handles upon closing', async () => {
    app = new LiveDesignerApp();
    await app.open();

    expect(document.querySelectorAll('.section-drag-handle').length).toBeGreaterThan(0);
    expect(document.querySelectorAll('.builder-drag-handle').length).toBeGreaterThan(0);

    app.close();

    expect(document.querySelectorAll('.section-drag-handle').length).toBe(0);
    expect(document.querySelectorAll('.builder-drag-handle').length).toBe(0);
  });
});
