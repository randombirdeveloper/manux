import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Drag Handles, Header Sortable, and Catalog Drop', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <header id="site-header" data-shell-section="shell-header">
        <div class="site-header__inner">
          <div class="site-header__brand">Brand</div>
          <div class="site-header__search">Search</div>
          <nav class="navbar site-header__nav">Nav</nav>
          <div class="site-header__utilities">Utilities</div>
        </div>
      </header>
      <main id="main-content" data-shell-section="shell-main">
        <div class="builder-column" data-shell-container="col-test"></div>
      </main>
      <footer id="site-footer" data-shell-section="shell-footer">
        <div class="site-footer__grid" data-shell-container="footer-columns">
          <div class="site-footer__col" data-shell-col="brand">
            <div class="footer-brand">Logo</div>
            <p class="footer-desc">Desc</p>
          </div>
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
           data-i18n='{"widget_custom_card":"Özel Kart"}'>
        <div class="live-designer-panel__header">
          <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved"></span>
            <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
          </div>
        </div>
        <div id="designer-tree-container"></div>
        <div id="designer-catalog-list"></div>
        <div id="designer-properties-container"></div>
        <button id="btn-designer-preview"></button>
        <button id="btn-designer-publish"></button>
        <button id="btn-designer-undo"></button>
        <button id="btn-designer-redo"></button>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: {
              catalog: [
                {
                  name: 'custom-card',
                  icon: 'fa-id-card',
                  default_props: { title: 'Dropped Card', content: 'Dropped Content' },
                  editable_props: { title: 'text', content: 'textarea' },
                },
              ],
            },
          }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: {
              id: 1,
              draft_version: 1,
              documents: {
                shell: {
                  nodes: [
                    {
                      id: 'shell-header',
                      role: 'header',
                      type: 'container',
                      children: [
                        { id: 'hdr-brand', name: 'hdr-brand', type: 'component' },
                        { id: 'hdr-search', name: 'hdr-search', type: 'component' },
                        { id: 'hdr-nav', name: 'hdr-nav', type: 'component' },
                        { id: 'hdr-user', name: 'hdr-user', type: 'component' },
                      ],
                    },
                    {
                      id: 'col-test',
                      role: 'column',
                      type: 'container',
                      children: [],
                    },
                  ],
                },
              },
            },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });

    app = new LiveDesignerApp();
  });

  afterEach(() => {
    if (app) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('injects drag handles when opened and removes them when closed', async () => {
    await app.open();

    const brandHandle = document.querySelector('.site-header__brand .builder-drag-handle');
    expect(brandHandle).not.toBeNull();

    app.close();

    const removedHandle = document.querySelector('.site-header__brand .builder-drag-handle');
    expect(removedHandle).toBeNull();
  });

  it('reorders header child nodes when header items are moved', async () => {
    await app.open();

    const headerInner = document.querySelector('.site-header__inner');
    const brand = document.querySelector('.site-header__brand');
    const search = document.querySelector('.site-header__search');

    headerInner.insertBefore(search, brand);

    app.handleCanvasHeaderItemMove();

    const headerNode = app.draft.documents.shell.nodes[0];
    expect(headerNode.children[0].id).toBe('hdr-search');
    expect(headerNode.children[1].id).toBe('hdr-brand');
    expect(app.hasChanges).toBe(true);
  });

  it('handles catalog item drop into column and creates interactive widget', async () => {
    await app.open();

    const targetCol = document.querySelector('[data-shell-container="col-test"]');
    const dummyDroppedEl = document.createElement('div');
    dummyDroppedEl.className = 'designer-catalog-item';
    dummyDroppedEl.dataset.componentName = 'custom-card';
    targetCol.appendChild(dummyDroppedEl);

    app.handleCatalogDrop({
      item: dummyDroppedEl,
      to: targetCol,
      newIndex: 0,
    });

    const colNode = app.draft.documents.shell.nodes[1];
    expect(colNode.children.length).toBe(1);
    expect(colNode.children[0].name).toBe('custom-card');
    expect(colNode.children[0].props.title).toBe('Dropped Card');

    const createdWidget = targetCol.querySelector('.builder-widget-wrapper');
    expect(createdWidget).not.toBeNull();
    expect(createdWidget.dataset.component).toBe('custom-card');
    expect(createdWidget.innerHTML).toContain('Dropped Card');
    expect(app.selectedNodeId).toBe(colNode.children[0].id);
  });
});
