import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp V3 Capabilities', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div id="site-header" data-shell-section="shell-header">Header</div>
      <main id="main-content" data-shell-section="shell-main">
        <div class="builder-column" data-shell-container="col-1">
          <div class="builder-widget-wrapper" data-shell-widget="w_social_1" data-component="footer-social-links">
            <div class="social-inner">Socials</div>
          </div>
        </div>
      </main>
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
           data-i18n='{"widget_footer_social_links":"Sosyal Medya Linkleri","prop_link":"URL","prop_icon_size":"Boyut","prop_links_order":"Sıralama"}'>
        <div class="live-designer-panel__header">
          <div class="viewport-switcher">
            <button type="button" class="viewport-btn active" data-viewport="desktop"></button>
            <button type="button" class="viewport-btn" data-viewport="tablet"></button>
            <button type="button" class="viewport-btn" data-viewport="mobile"></button>
          </div>
          <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved"></span>
            <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
          </div>
        </div>
        <div class="live-designer-tabs">
          <button type="button" class="designer-tab-btn active" data-tab="tree">Ağaç</button>
          <button type="button" class="designer-tab-btn" data-tab="catalog">Katalog</button>
          <button type="button" class="designer-tab-btn" data-tab="properties">Özellikler</button>
        </div>
        <div id="tab-pane-tree" class="designer-pane active">
          <div id="designer-tree-container"></div>
        </div>
        <div id="tab-pane-catalog" class="designer-pane hidden">
          <div id="designer-catalog-list"></div>
        </div>
        <div id="tab-pane-properties" class="designer-pane hidden">
          <div id="designer-properties-container"></div>
        </div>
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
                  name: 'footer-social-links',
                  icon: 'fa-share-nodes',
                  default_props: {
                    link: 'https://example.com',
                    icon_size: 16,
                    links_order: ['twitter', 'github', 'discord'],
                  },
                  editable_props: {
                    link: 'url',
                    icon_size: { type: 'number', min: 12, max: 48 },
                    links_order: 'sortable-list',
                  },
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
                      id: 'col-1',
                      role: 'column',
                      type: 'container',
                      children: [
                        {
                          id: 'w_social_1',
                          name: 'footer-social-links',
                          type: 'component',
                          props: {
                            link: 'https://initial.com',
                            icon_size: 18,
                            links_order: ['twitter', 'github', 'discord'],
                          },
                        },
                      ],
                    },
                    {
                      id: 'parent-box',
                      role: 'box',
                      type: 'container',
                      children: [
                        {
                          id: 'child-box',
                          role: 'box',
                          type: 'container',
                          children: [
                            {
                              id: 'grandchild-leaf',
                              name: 'custom-card',
                              type: 'component',
                              props: {},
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

  it('renders url, number, and sortable-list property inputs correctly', async () => {
    await app.open();
    app.selectNode('w_social_1');

    const urlInput = document.querySelector('input[data-prop-key="link"][type="url"]');
    expect(urlInput).not.toBeNull();
    expect(urlInput.value).toBe('https://initial.com');

    const numberInput = document.querySelector('input[data-prop-key="icon_size"][type="number"]');
    expect(numberInput).not.toBeNull();
    expect(numberInput.value).toBe('18');
    expect(numberInput.getAttribute('min')).toBe('12');
    expect(numberInput.getAttribute('max')).toBe('48');

    const sortableContainer = document.querySelector('.designer-sortable-list[data-prop-key="links_order"]');
    expect(sortableContainer).not.toBeNull();
    const items = sortableContainer.querySelectorAll('.designer-list-item-input');
    expect(items.length).toBe(3);
    expect(items[0].value).toBe('twitter');
    expect(items[1].value).toBe('github');
    expect(items[2].value).toBe('discord');
  });

  it('manipulates sortable-list items via add, move, and remove', async () => {
    await app.open();
    app.selectNode('w_social_1');

    const addBtn = document.querySelector('.btn-add-item[data-prop="links_order"]');
    expect(addBtn).not.toBeNull();
    addBtn.click();

    let node = app.findNodeById(app.draft.documents.shell.nodes, 'w_social_1');
    expect(node.props.links_order.length).toBe(4);
    expect(node.props.links_order[3]).toBe('');

    const downBtn = document.querySelector('.btn-move-item-down[data-prop="links_order"][data-index="0"]');
    downBtn.click();

    node = app.findNodeById(app.draft.documents.shell.nodes, 'w_social_1');
    expect(node.props.links_order[0]).toBe('github');
    expect(node.props.links_order[1]).toBe('twitter');

    const removeBtn = document.querySelector('.btn-remove-item[data-prop="links_order"][data-index="3"]');
    removeBtn.click();

    node = app.findNodeById(app.draft.documents.shell.nodes, 'w_social_1');
    expect(node.props.links_order.length).toBe(3);
  });

  it('manages responsive viewport switching and overrides', async () => {
    await app.open();
    app.selectNode('w_social_1');

    app.setViewport('mobile');
    expect(app.currentViewport).toBe('mobile');

    app.updateNodeProp('w_social_1', 'link', 'https://m.example.com');

    const overrides = app.draft.documents.shell.responsive_overrides?.mobile?.w_social_1;
    expect(overrides).toBeDefined();
    expect(overrides.link).toBe('https://m.example.com');

    const node = app.findNodeById(app.draft.documents.shell.nodes, 'w_social_1');
    expect(node.props.link).toBe('https://initial.com');

    const resetBtn = document.querySelector('[data-action="reset-responsive-override"]');
    expect(resetBtn).not.toBeNull();
    expect(resetBtn.parentElement.textContent).toContain('MOBILE Override');
    resetBtn.click();

    expect(app.draft.documents.shell.responsive_overrides?.mobile?.w_social_1).toBeUndefined();
  });

  it('prevents cyclic nesting during handleNodeMove', async () => {
    await app.open();

    const nodes = app.draft.documents.shell.nodes;
    const initialStructure = JSON.stringify(nodes);

    app.handleNodeMove({
      nodeId: 'parent-box',
      targetParentId: 'child-box',
      newIndex: 0,
    });
    expect(JSON.stringify(app.draft.documents.shell.nodes)).toBe(initialStructure);

    app.handleNodeMove({
      nodeId: 'parent-box',
      targetParentId: 'grandchild-leaf',
      newIndex: 0,
    });
    expect(JSON.stringify(app.draft.documents.shell.nodes)).toBe(initialStructure);

    app.handleNodeMove({
      nodeId: 'parent-box',
      targetParentId: 'parent-box',
      newIndex: 0,
    });
    expect(JSON.stringify(app.draft.documents.shell.nodes)).toBe(initialStructure);
  });

  it('edits, hides, and removes nodes in page-specific documents', async () => {
    await app.open();
    app.draft.documents.home = {
      scope_key: 'home',
      nodes: [
        {
          id: 'page-column',
          role: 'column',
          type: 'container',
          children: [
            { id: 'page-widget', name: 'custom-card', type: 'component', props: { title: 'Initial' } },
          ],
        },
      ],
    };

    app.renderTree();
    app.selectScope('home');
    expect(document.querySelector('[data-designer-scope="home"]')).not.toBeNull();

    app.selectNode('page-widget');
    app.updateNodeProp('page-widget', 'title', 'Updated');
    expect(app.draft.documents.home.nodes[0].children[0].props.title).toBe('Updated');

    app.toggleNodeVisibility('page-widget');
    expect(app.draft.documents.home.nodes[0].children[0].props.visible).toBe(false);

    window.Swal = { fire: vi.fn().mockResolvedValue({ isConfirmed: true }) };
    await app.deleteNode('page-widget');
    expect(app.draft.documents.home.nodes[0].children).toHaveLength(0);
  });
});
