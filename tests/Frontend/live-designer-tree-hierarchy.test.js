import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Tree Hierarchy and Localization', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    window.ForumDesignerI18n = {
      node_topbar: 'Üst Çubuk',
      node_body_wrapper: 'Sayfa Gövdesi',
      node_header_nav: 'Header Menüsü',
      node_sidebar_menu: 'Sidebar Menüsü',
      node_footer_columns: 'Footer Kolonları',
      tree_child_count: ':count alt öğe',
      tree_hidden_item: 'Gizli öğe',
      tree_show_item: 'Öğeyi Göster',
      tree_hide_item: 'Öğeyi Gizle',
      toggle_visibility: 'Görünürlüğü Değiştir',
    };

    document.body.innerHTML = `
      <div id="page-canvas">
        <header id="topbar" data-shell-section="topbar"></header>
        <div id="body_wrapper" data-shell-section="body_wrapper">
          <div id="col_1" data-shell-container="col_1">
            <div id="widget_1" class="builder-widget-wrapper" data-shell-widget="widget_1" data-widget-id="widget_1" data-component="custom-card"></div>
          </div>
        </div>
      </div>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts">
        <input type="search" id="designer-tree-search" />
        <div id="designer-tree-container"></div>
        <div id="designer-catalog-list"></div>
        <div id="designer-properties-container"></div>
        <button id="btn-designer-undo"></button>
        <button id="btn-designer-redo"></button>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({ data: [] }),
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: {
              id: 1,
              tenant_id: 'default',
              theme: 'default',
              documents: {
                shell: {
                  nodes: [
                    {
                      id: 'topbar',
                      type: 'container',
                      role: 'section',
                      children: [],
                    },
                    {
                      id: 'body_wrapper',
                      type: 'container',
                      role: 'section',
                      children: [
                        {
                          id: 'col_1',
                          type: 'container',
                          role: 'column',
                          children: [
                            {
                              id: 'widget_1',
                              type: 'widget',
                              component: 'custom-card',
                              props: { visible: true },
                            },
                          ],
                        },
                      ],
                    },
                  ],
                },
              },
            },
          }),
        });
      }
      return Promise.resolve({ ok: true, json: () => Promise.resolve({}) });
    });

    app = new LiveDesignerApp();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('translates technical node IDs into friendly localized display names', async () => {
    await app.open();
    const treeContainer = document.querySelector('#designer-tree-container');
    expect(treeContainer.textContent).toContain('Üst Çubuk');
    expect(treeContainer.textContent).toContain('Sayfa Gövdesi');
  });

  it('renders child count badge for nodes with children', async () => {
    await app.open();
    const countBadges = document.querySelectorAll('.designer-tree-badge');
    expect(countBadges.length).toBeGreaterThan(0);
    const bodyBadge = Array.from(countBadges).find((b) => b.textContent.includes('1'));
    expect(bodyBadge).toBeDefined();
  });

  it('renders chevron button for parent nodes and toggles collapse state on click', async () => {
    await app.open();
    const chevrons = document.querySelectorAll('.designer-tree-chevron');
    expect(chevrons.length).toBeGreaterThan(0);

    const firstChevron = chevrons[0];
    const nodeId = firstChevron.dataset.toggleTree;
    const childrenContainer = document.querySelector(`[data-tree-children="${nodeId}"]`);
    expect(childrenContainer.classList.contains('hidden')).toBe(false);

    firstChevron.click();
    expect(childrenContainer.classList.contains('hidden')).toBe(true);

    firstChevron.click();
    expect(childrenContainer.classList.contains('hidden')).toBe(false);
  });

  it('toggles node visibility via tree visibility button', async () => {
    await app.open();
    const visBtn = document.querySelector('[data-toggle-visibility="widget_1"]');
    expect(visBtn).not.toBeNull();

    const widgetNode = app.findNodeById(app.draft.documents.shell.nodes, 'widget_1');
    expect(widgetNode.props?.visible).not.toBe(false);

    visBtn.click();
    expect(widgetNode.props?.visible).toBe(false);

    const widgetEl = document.querySelector('[data-shell-widget="widget_1"]');
    expect(widgetEl.classList.contains('builder-node--hidden')).toBe(true);

    const treeNodeEl = document.querySelector('.designer-tree-node[data-node-id="widget_1"]');
    expect(treeNodeEl.classList.contains('designer-tree-node--hidden')).toBe(true);
  });

  it('filters tree nodes based on search input while preserving ancestor branches', async () => {
    await app.open();
    const searchInput = document.querySelector('#designer-tree-search');
    searchInput.value = 'çubuk';
    searchInput.dispatchEvent(new Event('input'));

    const topbarItem = document.querySelector('.designer-tree-item[data-node-id="topbar"]');
    expect(topbarItem.style.display).not.toBe('none');

    searchInput.value = 'nonexistent_query_xyz';
    searchInput.dispatchEvent(new Event('input'));
    expect(topbarItem.style.display).toBe('none');
  });
});
