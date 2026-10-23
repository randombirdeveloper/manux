import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Modular Canvas Direct Controls', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <header id="site-header" class="site-header" data-shell-section="shell-header">
        <div class="site-header__inner">
          <nav class="navbar site-header__nav">
            <a href="/forum" class="site-header__nav-link" data-nav-item-id="forum.index">Forum</a>
            <a href="/threads" class="site-header__nav-link" data-nav-item-id="threads.index">Threads</a>
            <a href="/categories" class="site-header__nav-link" data-nav-item-id="categories.index">Categories</a>
          </nav>
        </div>
      </header>

      <main id="main-content" data-shell-section="shell-main">
        <div class="builder-column" data-shell-container="main-col">
          <div class="builder-widget-wrapper" data-shell-widget="w_card_1" data-widget-id="w_card_1" data-component="custom-card">
            <div class="card-inner">Card Content</div>
          </div>
          <div class="builder-widget-wrapper" data-shell-widget="w_categories_1" data-widget-id="w_categories_1" data-component="category-list">
            <div class="category-list-items">
              <div class="category-card" data-item-id="10">Category 10</div>
              <div class="category-card" data-item-id="20">Category 20</div>
              <div class="category-card" data-item-id="30">Category 30</div>
            </div>
          </div>
        </div>
      </main>

      <button id="live-designer-toggle" aria-expanded="false"></button>
      <div id="live-designer-panel" class="live-designer-panel hidden"
           data-tenant-id="default"
           data-theme="default"
           data-can-publish="true"
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts">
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
          json: () => Promise.resolve({
            data: [
              {
                name: 'custom-card',
                editable_props: { title: 'text', content: 'textarea' },
                default_props: { title: 'Default Card', content: 'Content' }
              },
              {
                name: 'empty-props-widget',
                editable_props: {},
                default_props: {}
              }
            ]
          }),
        });
      }
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({
          data: {
            id: 1,
            draft_version: 1,
            settings: { nav_order: [] },
            documents: {
              shell: {
                nodes: [
                  {
                    id: 'shell-main',
                    type: 'container',
                    role: 'main',
                    children: [
                      {
                        id: 'main-col',
                        type: 'container',
                        role: 'column',
                        children: [
                          {
                            id: 'w_card_1',
                            type: 'component',
                            name: 'custom-card',
                            props: { title: 'Initial Card', content: 'Initial Body', visible: true }
                          },
                          {
                            id: 'w_categories_1',
                            type: 'component',
                            name: 'category-list',
                            props: { manual_order: [10, 20, 30] }
                          }
                        ]
                      }
                    ]
                  }
                ]
              }
            }
          }
        }),
      });
    });

    window.Swal = {
      fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
      close: vi.fn(),
    };

    app = new LiveDesignerApp();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('injects element toolbars on canvas components when opened', async () => {
    await app.open();

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    expect(widget).not.toBeNull();

    const toolbar = widget.querySelector('.builder-element-toolbar');
    expect(toolbar).not.toBeNull();
    expect(toolbar.querySelector('.builder-toolbar-btn--toggle-visibility')).not.toBeNull();
    expect(toolbar.querySelector('.builder-toolbar-btn--delete')).not.toBeNull();
  });

  it('toggles component visibility, applies hidden styling and supports undo', async () => {
    await app.open();

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    expect(widget.classList.contains('builder-node--hidden')).toBe(false);

    app.toggleNodeVisibility('w_card_1');

    const node = app.findNode('w_card_1').node;
    expect(node.props.visible).toBe(false);
    expect(widget.classList.contains('builder-node--hidden')).toBe(true);

    app.undo();

    expect(node.props.visible).toBe(true);
    expect(widget.classList.contains('builder-node--hidden')).toBe(false);
  });

  it('confirms and deletes component with SweetAlert and supports undo', async () => {
    await app.open();

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    expect(widget).not.toBeNull();

    await app.confirmAndDeleteNode('w_card_1');

    expect(window.Swal.fire).toHaveBeenCalled();
    expect(document.querySelector('[data-shell-widget="w_card_1"]')).toBeNull();
    expect(app.findNode('w_card_1').node).toBeNull();

    app.undo();

    const restoredNode = app.findNode('w_card_1').node;
    expect(restoredNode).not.toBeNull();
    expect(restoredNode.id).toBe('w_card_1');
  });

  it('renders breadcrumbs when a component is selected', async () => {
    await app.open();

    app.selectNode('w_card_1');

    const container = document.querySelector('#designer-properties-container');
    const breadcrumb = container.querySelector('.designer-breadcrumb');
    expect(breadcrumb).not.toBeNull();
    expect(breadcrumb.textContent.toLowerCase()).toContain('column');
  });

  it('shows empty properties placeholder when component has no editable properties', async () => {
    await app.open();

    const emptyNode = { id: 'w_empty_1', type: 'component', name: 'empty-props-widget', props: {} };
    app.draft.documents.shell.nodes[0].children[0].children.push(emptyNode);

    app.selectNode('w_empty_1');

    const container = document.querySelector('#designer-properties-container');
    expect(container.querySelector('.designer-empty-props-hint')).not.toBeNull();
  });

  it('reorders header navigation and records history', async () => {
    await app.open();

    const nav = document.querySelector('.site-header__nav');
    const links = Array.from(nav.querySelectorAll('a'));
    nav.appendChild(links[0]);

    app.handleCanvasHeaderNavMove({ to: nav });

    expect(app.draft.settings.nav_order).toEqual(['threads.index', 'categories.index', 'forum.index']);

    app.undo();

    expect(app.draft.settings.nav_order).toEqual([]);
  });

  it('reorders manual item list in component props and records history', async () => {
    await app.open();

    const listContainer = document.querySelector('.category-list-items');
    const items = Array.from(listContainer.querySelectorAll('.category-card'));
    listContainer.appendChild(items[0]);

    app.handleCanvasListItemMove({ to: listContainer });

    const node = app.findNode('w_categories_1').node;
    expect(node.props.manual_order).toEqual([20, 30, 10]);

    app.undo();

    expect(node.props.manual_order).toEqual([10, 20, 30]);
  });
});
