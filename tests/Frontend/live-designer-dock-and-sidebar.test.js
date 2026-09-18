import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Dock Position and Sidebar Navigation Sortable', () => {
  let app;
  const storageStore = new Map();

  beforeEach(() => {
    storageStore.clear();
    const mockStorage = {
      getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
      setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
      removeItem: vi.fn((key) => { storageStore.delete(key); }),
      clear: vi.fn(() => { storageStore.clear(); }),
      key: vi.fn((index) => Array.from(storageStore.keys())[index] || null),
      get length() {
        return storageStore.size;
      },
    };
    Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });

    document.body.className = '';
    document.body.innerHTML = `
      <div class="layout-sidebar" data-layout="sidebar">
        <nav class="layout-sidebar__nav" id="sidebar-nav">
          <div class="sidebar-nav__section">
            <span class="sidebar-nav__section-title">Keşfet</span>
            <ul class="sidebar-nav__list">
              <li class="sidebar-nav__item">
                <a href="/threads" data-nav-key="threads">Tartışmalar</a>
              </li>
              <li class="sidebar-nav__item">
                <a href="/categories" data-nav-key="categories">Kategoriler</a>
              </li>
              <li class="sidebar-nav__item">
                <a href="/blog" data-nav-key="blog">Blog</a>
              </li>
            </ul>
          </div>
        </nav>
        <div class="layout-sidebar__content">
          <div id="site-header" data-shell-section="shell-header">Header</div>
          <main id="main-content" data-shell-section="shell-main">Main</main>
          <div id="stats" data-shell-section="shell-stats">Stats</div>
          <footer id="site-footer" data-shell-section="shell-footer">Footer</footer>
        </div>
      </div>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-can-category="true"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts"
           data-categories-url="/api/v1/categories"
           data-i18n='{"dock_left_tooltip":"Sola Sabitle","dock_right_tooltip":"Sağa Sabitle","section_header":"Header","section_main":"Ana İçerik","section_stats":"İstatistikler","section_footer":"Alt Bilgi"}'>
        <div class="live-designer-panel__header">
          <button type="button" id="btn-designer-dock" class="live-designer-panel__dock" title="Sağa Sabitle"></button>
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
              settings: {},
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
      if (opts && opts.method === 'PUT') {
        return Promise.resolve({
          status: 200,
          json: () => Promise.resolve({ data: { draft_version: 2 } }),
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

  it('defaults to dock-right when sidebar layout is detected', () => {
    app = new LiveDesignerApp();
    expect(app.dockPosition).toBe('right');
    const panel = document.querySelector('#live-designer-panel');
    expect(panel.classList.contains('live-designer-panel--dock-right')).toBe(true);
  });

  it('defaults to dock-left when layout is not sidebar', () => {
    const sidebar = document.querySelector('.layout-sidebar');
    sidebar.classList.remove('layout-sidebar');
    sidebar.removeAttribute('data-layout');

    app = new LiveDesignerApp();
    expect(app.dockPosition).toBe('left');
    const panel = document.querySelector('#live-designer-panel');
    expect(panel.classList.contains('live-designer-panel--dock-right')).toBe(false);
  });

  it('toggles dock position and updates body classes and localStorage', async () => {
    app = new LiveDesignerApp();
    await app.open();

    expect(document.body.classList.contains('designer-dock-right')).toBe(true);

    const dockBtn = document.querySelector('#btn-designer-dock');
    dockBtn.click();

    expect(app.dockPosition).toBe('left');
    expect(document.body.classList.contains('designer-dock-right')).toBe(false);
    expect(localStorage.getItem('live_designer_dock')).toBe('left');

    dockBtn.click();
    expect(app.dockPosition).toBe('right');
    expect(document.body.classList.contains('designer-dock-right')).toBe(true);
    expect(localStorage.getItem('live_designer_dock')).toBe('right');

    app.close();
    expect(document.body.classList.contains('designer-dock-right')).toBe(false);
  });

  it('injects handles into sidebar items and allows reordering', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const sidebarItems = document.querySelectorAll('.sidebar-nav__item');
    expect(sidebarItems.length).toBe(3);
    sidebarItems.forEach((item) => {
      const handle = item.querySelector('.builder-drag-handle');
      expect(handle).not.toBeNull();
    });

    const list = document.querySelector('.sidebar-nav__list');
    const firstItem = list.children[0];
    const thirdItem = list.children[2];
    list.insertBefore(thirdItem, firstItem);

    app.handleSidebarNavMove({ to: list });

    expect(app.draft.settings.sidebar_nav['Keşfet']).toEqual(['blog', 'threads', 'categories']);
    expect(app.hasChanges).toBe(true);
  });
});
