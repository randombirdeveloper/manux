import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('Live Designer Features Suite', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div class="layout-sidebar" data-layout="sidebar">
        <div class="layout-sidebar__content">
          <div id="site-header" data-shell-section="shell-header">Header</div>
          <main id="main-content" data-shell-section="shell-main">
            <section class="builder-section" data-builder-section="sec-1">
              <div class="container">
                <div class="builder-column" data-builder-col="col-1">
                  <div class="builder-widget-wrapper" data-shell-widget="w-1" id="w-1">Widget 1</div>
                </div>
                <div class="category-grid">
                  <div class="category-card" data-category-id="10" data-href="/categories/10">Cat 10</div>
                  <div class="category-card" data-category-id="20" data-href="/categories/20">Cat 20</div>
                </div>
              </div>
            </section>
          </main>
          <div class="site-container layout-sidebar__info-widgets" data-shell-section="shell-stats">
            <div class="statistics-grid">
              <div class="stat-metric-card" data-stat-card="topics">
                <span class="stat-metric-label" data-i18n-key="admin.nav.topics">Konular</span>
              </div>
              <div class="stat-metric-card" data-stat-card="posts">
                <span class="stat-metric-label" data-i18n-key="admin.analytics.posts">Mesajlar</span>
              </div>
            </div>
          </div>
          <footer id="site-footer" data-shell-section="shell-footer">
            <div class="site-footer__grid" data-shell-container="footer-columns">
              <div class="site-footer__col" data-shell-col="brand">Brand</div>
            </div>
          </footer>
        </div>
      </div>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-can-category="true"
           data-csrf-token="test-csrf-token-123"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts"
           data-categories-url="/api/v1/categories"
           data-translations-url="/api/v1/translations/overrides"
           data-i18n='{"drag_category":"Kategoriyi Taşı","drag_stat_card":"İstatistik Kartını Taşı","edit_translation":"Çeviriyi Düzenle","add_component_zone":"+ Yeni Bileşen Ekle"}'>
        <div id="designer-save-status"></div>
        <div id="tab-pane-tree" class="designer-pane active">
          <button type="button" id="btn-tree-add-component"></button>
          <input type="text" id="designer-tree-search" />
          <div id="designer-tree-container"></div>
        </div>
        <div id="tab-pane-catalog" class="designer-pane hidden">
          <input type="text" id="designer-catalog-search" />
          <div id="designer-catalog-list"></div>
        </div>
        <div id="tab-pane-categories" class="designer-pane hidden">
          <div id="designer-category-tree"></div>
        </div>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url, opts = {}) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: {
              catalog: [
                { name: 'custom-card', icon: 'fa-id-card' },
                { name: 'custom-button', icon: 'fa-square' },
              ],
              categories: [
                { id: 1, name: 'Genel', parent_id: null, order_position: 0 },
                { id: 2, name: 'Duyurular', parent_id: 1, order_position: 0 },
              ],
            },
          }),
        });
      }
      if (url.includes('/categories/2')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: { id: 2, name: 'Duyurular Güncel', parent_id: null, order_position: 1 },
          }),
        });
      }
      if (url.includes('/categories')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: [
              { id: 1, name: 'Genel', parent_id: null, order_position: 0 },
              { id: 2, name: 'Duyurular', parent_id: 1, order_position: 0 },
            ],
          }),
        });
      }
      if (url.includes('/translations/overrides')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            success: true,
            data: { message: 'success' },
          }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: {
              id: 10,
              draft_version: 1,
              settings: {},
              documents: {
                shell: {
                  nodes: [
                    { id: 'shell-main', role: 'main', children: [
                      { id: 'sec-1', role: 'section', children: [
                        { id: 'col-1', role: 'column', children: [
                          { id: 'w-1', name: 'custom-card' }
                        ]}
                      ]}
                    ]}
                  ]
                }
              }
            }
          }),
        });
      }
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: {} }),
      });
    });

    window.Swal = {
      fire: vi.fn().mockResolvedValue({ isConfirmed: true, value: 'Yeni Konu Başlığı' }),
    };

    app = new LiveDesignerApp();
  });

  afterEach(() => {
    if (app && app.isOpen) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('reads CSRF token and passes it in request headers', () => {
    expect(app.csrfToken).toBe('test-csrf-token-123');
    const headers = app.getHeaders();
    expect(headers['X-CSRF-Token']).toBe('test-csrf-token-123');
    expect(headers['Content-Type']).toBe('application/json');
  });

  it('loads catalog without throwing TypeError and renders items', async () => {
    await app.open();
    expect(app.catalog.length).toBe(2);
    const catalogList = document.querySelector('#designer-catalog-list');
    expect(catalogList.children.length).toBe(2);
    expect(catalogList.querySelector('[data-component-name="custom-card"]')).not.toBeNull();
  });

  it('renders category tree hierarchy with dual handles and allows inline rename', async () => {
    await app.open();
    await app.renderCategories();

    const catTree = document.querySelector('#designer-category-tree');
    expect(catTree).not.toBeNull();

    const cat1 = catTree.querySelector('[data-category-id="1"]');
    const cat2 = catTree.querySelector('[data-category-id="2"]');
    expect(cat1).not.toBeNull();
    expect(cat2).not.toBeNull();

    const leftHandles = catTree.querySelectorAll('.category-drag-left');
    const rightHandles = catTree.querySelectorAll('.category-drag-right');
    expect(leftHandles.length).toBe(2);
    expect(rightHandles.length).toBe(2);

    const nameLabel = cat2.querySelector('.category-name-label');
    expect(nameLabel).not.toBeNull();
    nameLabel.click();

    const renameInput = cat2.querySelector('.category-rename-input');
    expect(renameInput).not.toBeNull();
    expect(renameInput.value).toBe('Duyurular');

    renameInput.value = 'Duyurular Güncel';
    renameInput.dispatchEvent(new Event('blur'));

    expect(global.fetch).toHaveBeenCalledWith(
      expect.stringContaining('/api/v1/categories/2'),
      expect.objectContaining({
        method: 'PUT',
        headers: expect.objectContaining({ 'X-CSRF-Token': 'test-csrf-token-123' }),
      })
    );
  });

  it('handles moving a category to update its parent_id and order_position', async () => {
    await app.open();
    await app.renderCategories();

    const itemEl = document.querySelector('[data-category-id="2"]');
    const toList = document.querySelector('.designer-category-root');

    await app.handleCategoryMove({
      item: itemEl,
      to: toList,
      newIndex: 1,
    });

    expect(global.fetch).toHaveBeenCalledWith(
      expect.stringContaining('/api/v1/categories/2'),
      expect.objectContaining({
        method: 'PUT',
        headers: expect.objectContaining({ 'X-CSRF-Token': 'test-csrf-token-123' }),
        body: JSON.stringify({ parent_id: null, order_position: 1 }),
      })
    );
  });

  it('initializes statistics cards sortable and handles reordering', async () => {
    await app.open();
    expect(document.querySelectorAll('.stat-metric-card .builder-drag-handle').length).toBe(2);

    const grid = document.querySelector('.statistics-grid');
    const firstCard = grid.children[0];
    grid.appendChild(firstCard);

    app.handleStatsItemMove({ to: grid });
    expect(app.draft.settings.stats_cards_order).toEqual(['posts', 'topics']);
    expect(app.hasChanges).toBe(true);
  });

  it('injects section handles only into top-level shell sections and not inner builder sections', async () => {
    await app.open();
    const mainShellHandle = document.querySelector('#main-content > .section-drag-handle');
    expect(mainShellHandle).not.toBeNull();

    const innerBuilderHandle = document.querySelector('.builder-section > .section-drag-handle');
    expect(innerBuilderHandle).toBeNull();

    const innerSectionGrip = document.querySelector('.builder-section > .inner-section-drag-handle');
    expect(innerSectionGrip).not.toBeNull();
  });

  it('reverts widget move if target container is invalid or outside columns', async () => {
    await app.open();
    const widget = document.querySelector('#w-1');
    const invalidTarget = document.querySelector('#site-header');
    const originalCol = document.querySelector('[data-builder-col="col-1"]');

    app.handleCanvasWidgetMove({
      item: widget,
      from: originalCol,
      to: invalidTarget,
      oldIndex: 0,
      newIndex: 0,
    });

    expect(originalCol.contains(widget)).toBe(true);
  });

  it('attaches translation edit badges and opens Swal dialog on interaction', async () => {
    await app.open();
    const topicLabel = document.querySelector('[data-i18n-key="admin.nav.topics"]');
    expect(topicLabel).not.toBeNull();

    const badge = topicLabel.querySelector('.i18n-edit-badge');
    expect(badge).not.toBeNull();

    badge.click();
    expect(window.Swal.fire).toHaveBeenCalled();
  });

  it('handles 409 conflict by querying server version and retrying', async () => {
    await app.open();
    app.draft = {
      id: 1,
      draft_version: 1,
      documents: { shell: { nodes: [] } },
    };

    let putCount = 0;
    global.fetch = vi.fn().mockImplementation((url, options = {}) => {
      const method = options.method || 'GET';
      if (method === 'PUT') {
        putCount++;
        if (putCount === 1) {
          return Promise.resolve({
            status: 409,
            ok: false,
            json: () => Promise.resolve({ error: 'version_conflict' }),
          });
        }
        return Promise.resolve({
          status: 200,
          ok: true,
          json: () => Promise.resolve({ data: { draft_version: 3 } }),
        });
      }
      if (method === 'GET' && url.includes('/drafts')) {
        return Promise.resolve({
          status: 200,
          ok: true,
          json: () => Promise.resolve({ data: { id: 1, draft_version: 2 } }),
        });
      }
      return Promise.resolve({
        status: 200,
        ok: true,
        json: () => Promise.resolve({ data: {} }),
      });
    });

    await app.saveDraft();
    expect(putCount).toBe(2);
    expect(app.draft.draft_version).toBe(3);
  });

  it('deduplicates categories and strictly prevents subcategories from repeating at root', async () => {
    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/categories')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: [
              { id: 1, name: 'Genel', parent_id: null, order_position: 0 },
              { id: 2, name: 'Duyurular', parent_id: 1, order_position: 0 },
              { id: 3, name: 'Genel', parent_id: null, order_position: 1 },
              { id: 4, name: 'Yazilim', parent_id: 1, order_position: 1 },
            ],
          }),
        });
      }
      return Promise.resolve({ ok: true, json: () => Promise.resolve({ data: {} }) });
    });

    await app.renderCategories();
    const catTree = document.querySelector('#designer-category-tree');
    expect(catTree).not.toBeNull();

    const rootList = catTree.querySelector('.designer-category-root');
    expect(rootList).not.toBeNull();

    const rootItems = Array.from(rootList.querySelectorAll(':scope > .designer-cat-item'));
    expect(rootItems.length).toBe(1);
    expect(rootItems[0].dataset.categoryId).toBe('1');

    const subList = rootItems[0].querySelector('.designer-cat-sublist');
    expect(subList).not.toBeNull();
    const subItems = Array.from(subList.querySelectorAll(':scope > .designer-cat-item'));
    expect(subItems.length).toBe(2);

    const allDuyurular = catTree.querySelectorAll('.designer-cat-item[data-category-id="2"]');
    expect(allDuyurular.length).toBe(1);
  });

  it('injects category drag handles and handles category move on canvas', async () => {
    await app.open();
    const catCard = document.querySelector('.category-card[data-category-id="10"]');
    expect(catCard).not.toBeNull();

    const handle = catCard.querySelector('.category-card__drag-handle');
    expect(handle).not.toBeNull();

    let putCalled = false;
    let putBody = null;
    global.fetch = vi.fn().mockImplementation((url, opts = {}) => {
      if ((opts.method || 'GET') === 'PUT' && url.includes('/categories/')) {
        putCalled = true;
        putBody = JSON.parse(opts.body || '{}');
        return Promise.resolve({ ok: true, json: () => Promise.resolve({ data: {} }) });
      }
      return Promise.resolve({ ok: true, json: () => Promise.resolve({ data: [] }) });
    });

    const grid = document.querySelector('.category-grid');
    await app.handleCanvasCategoryMove({
      item: catCard,
      to: grid,
    });

    expect(putCalled).toBe(true);
    expect(putBody).toHaveProperty('order_position');
  });

  it('injects add component zones into columns and opens component picker', async () => {
    await app.open();
    const addZone = document.querySelector('.builder-column .builder-add-component-zone');
    expect(addZone).not.toBeNull();

    const addBtn = addZone.querySelector('.builder-add-component-btn');
    expect(addBtn).not.toBeNull();

    addBtn.click();
    expect(window.Swal.fire).toHaveBeenCalled();
  });

  it('tree add component button switches to catalog tab and focuses search', async () => {
    await app.open();
    const treeAddBtn = document.querySelector('#btn-tree-add-component');
    expect(treeAddBtn).not.toBeNull();

    treeAddBtn.click();
    expect(app.activeTab).toBe('catalog');
  });
});

