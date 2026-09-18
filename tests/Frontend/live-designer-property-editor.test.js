import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Property Editor & Real-time Updates', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div id="site-header" data-shell-section="shell-header">Header</div>
      <main id="main-content" data-shell-section="shell-main">
        <div class="builder-column" data-shell-container="col-1">
          <div class="builder-widget-wrapper" data-shell-widget="w_card_1" data-component="custom-card">
            <div class="card-inner">Initial Card</div>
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
           data-i18n='{"widget_custom_card":"Özel Kart","prop_title":"Başlık","prop_content":"İçerik","prop_variant":"Varyant"}'>
        <div class="live-designer-panel__header">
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
                  name: 'custom-card',
                  icon: 'fa-id-card',
                  default_props: { title: 'Card Title', content: 'Card content', variant: 'default' },
                  editable_props: { title: 'text', content: 'textarea', variant: 'select:default,glass,hoverable' },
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
                          id: 'w_card_1',
                          name: 'custom-card',
                          type: 'component',
                          props: { title: 'Initial Card Title', content: 'Initial Content', variant: 'default' },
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

  it('selects widget on canvas click, opens properties tab, and renders inputs', async () => {
    await app.open();

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    widget.click();

    expect(app.selectedNodeId).toBe('w_card_1');
    expect(widget.classList.contains('designer-selected')).toBe(true);

    const propsPane = document.querySelector('#tab-pane-properties');
    expect(propsPane.classList.contains('active')).toBe(true);

    const titleInput = document.querySelector('input[data-prop-key="title"]');
    expect(titleInput).not.toBeNull();
    expect(titleInput.value).toBe('Initial Card Title');

    const contentTextarea = document.querySelector('textarea[data-prop-key="content"]');
    expect(contentTextarea).not.toBeNull();
    expect(contentTextarea.value).toBe('Initial Content');
  });

  it('updates draft node and canvas preview when input changes', async () => {
    await app.open();
    app.selectNode('w_card_1');

    const titleInput = document.querySelector('input[data-prop-key="title"]');
    titleInput.value = 'Updated Card Heading';
    titleInput.dispatchEvent(new Event('input', { bubbles: true }));

    const node = app.findNodeById(app.draft.documents.shell.nodes, 'w_card_1');
    expect(node.props.title).toBe('Updated Card Heading');
    expect(app.hasChanges).toBe(true);

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    expect(widget.innerHTML).toContain('Updated Card Heading');
  });

  it('deletes selected node and cleans up canvas', async () => {
    await app.open();
    app.selectNode('w_card_1');

    window.Swal = {
      fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
    };

    await app.deleteNode('w_card_1');

    const node = app.findNodeById(app.draft.documents.shell.nodes, 'w_card_1');
    expect(node).toBeNull();

    const widget = document.querySelector('[data-shell-widget="w_card_1"]');
    expect(widget).toBeNull();
    expect(app.selectedNodeId).toBeNull();
  });
});
