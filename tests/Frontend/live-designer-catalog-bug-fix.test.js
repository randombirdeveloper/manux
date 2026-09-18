import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Catalog Bug Fix & Robustness', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div id="site-header" data-shell-section="shell-header">Header</div>
      <main id="main-content" data-shell-section="shell-main">Main</main>
      <footer id="site-footer" data-shell-section="shell-footer">Footer</footer>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-can-category="true"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts"
           data-categories-url="/api/v1/categories"
           data-i18n='{"widget_custom_card":"Özel Kart"}'>
        <div class="live-designer-panel__header">
          <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved"></span>
            <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
          </div>
        </div>
        <div id="designer-tree-container"></div>
        <div id="designer-catalog-list"></div>
        <div id="designer-category-tree"></div>
        <div id="designer-properties-container"></div>
        <button id="btn-designer-preview"></button>
        <button id="btn-designer-publish"></button>
        <button id="btn-designer-undo"></button>
        <button id="btn-designer-redo"></button>
      </div>
    `;
  });

  afterEach(() => {
    if (app) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('loads catalog when API returns nested object with catalog array without error', async () => {
    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            success: true,
            data: {
              catalog: [
                { name: 'custom-card', icon: 'fa-id-card', default_props: { title: 'Card' }, editable_props: { title: 'text' } },
                { name: 'custom-text', icon: 'fa-align-left', default_props: {}, editable_props: {} }
              ],
              categories: [
                { id: 1, name: 'General', parent_id: null, order_position: 1 }
              ]
            }
          }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: {
              id: 1,
              draft_version: 1,
              documents: { shell: { nodes: [] } },
            },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });

    app = new LiveDesignerApp();
    await app.open();

    expect(Array.isArray(app.catalog)).toBe(true);
    expect(app.catalog.length).toBe(2);
    expect(app.catalog[0].name).toBe('custom-card');

    const catalogList = document.querySelector('#designer-catalog-list');
    expect(catalogList.innerHTML).toContain('custom-card');
  });

  it('loads catalog when API returns flat array', async () => {
    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: [
              { name: 'hero', icon: 'fa-star' }
            ]
          }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: { id: 1, draft_version: 1, documents: { shell: { nodes: [] } } },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });

    app = new LiveDesignerApp();
    await app.open();

    expect(Array.isArray(app.catalog)).toBe(true);
    expect(app.catalog.length).toBe(1);
    expect(app.catalog[0].name).toBe('hero');
  });

  it('falls back safely to empty array when catalog data is null', async () => {
    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          json: () => Promise.resolve({ data: null }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: { id: 1, draft_version: 1, documents: { shell: { nodes: [] } } },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });

    app = new LiveDesignerApp();
    await app.open();

    expect(Array.isArray(app.catalog)).toBe(true);
    expect(app.catalog.length).toBe(0);
  });
});
