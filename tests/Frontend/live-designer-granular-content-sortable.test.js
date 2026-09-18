import { describe, it, expect, beforeEach, vi } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Granular Content and Widget Sortable Features', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div id="site-header" data-shell-section="shell-header">Header</div>
      <main id="main-content" class="site-main" data-shell-section="shell-main">
        <section class="builder-section" data-builder-section="sec-hero">
          <div class="builder-column" data-shell-container="col-hero">
            <div class="builder-widget-wrapper" data-shell-widget="w-hero" data-component="hero">Hero Widget</div>
          </div>
        </section>
        <section class="builder-section" data-builder-section="sec-main">
          <div class="builder-row">
            <div class="builder-column" data-shell-container="col-content">
              <div class="builder-widget-wrapper" data-shell-widget="w-overview" data-component="forum-overview">Overview Widget</div>
              <div class="builder-widget-wrapper" data-shell-widget="w-categories" data-component="category-list">Categories Widget</div>
            </div>
            <div class="builder-column" data-shell-container="col-sidebar">
              <div class="builder-widget-wrapper" data-shell-widget="w-announcement" data-component="announcement">Announcement Widget</div>
              <div class="builder-widget-wrapper" data-shell-widget="w-active-members" data-component="active-members">Active Members Widget</div>
              <div class="builder-widget-wrapper" data-shell-widget="w-leaderboard" data-component="leaderboard">Leaderboard Widget</div>
            </div>
          </div>
        </section>
        <section class="builder-section" data-builder-section="sec-forum-stats">
          <div class="builder-column" data-shell-container="col-forum-stats">
            <div class="builder-widget-wrapper" data-shell-widget="w-forum-stats" data-component="forum-stats">Stats Widget</div>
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
           data-i18n='{"widget_hero":"Kahraman Alanı","widget_forum_overview":"Tartışma Akışı","widget_category_list":"Kategori Listesi","widget_announcement":"Duyuru"}'>
        <div class="live-designer-panel__header">
          <div class="live-designer-panel__header-left">
            <h3 id="live-designer-title">Live Designer</h3>
          </div>
          <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved"></span>
            <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
          </div>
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
          json: () => Promise.resolve({ data: [{ name: 'hero', icon: 'fa-star' }] }),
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
                    {
                      id: 'shell-main-container',
                      role: 'main',
                      type: 'container',
                      children: [
                        {
                          id: 'sec-hero',
                          role: 'section',
                          type: 'container',
                          children: [
                            {
                              id: 'col-hero',
                              role: 'column',
                              type: 'container',
                              children: [{ id: 'w-hero', name: 'hero', type: 'component' }],
                            },
                          ],
                        },
                        {
                          id: 'sec-main',
                          role: 'section',
                          type: 'container',
                          children: [
                            {
                              id: 'col-content',
                              role: 'column',
                              type: 'container',
                              children: [
                                { id: 'w-overview', name: 'forum-overview', type: 'component' },
                                { id: 'w-categories', name: 'category-list', type: 'component' },
                              ],
                            },
                            {
                              id: 'col-sidebar',
                              role: 'column',
                              type: 'container',
                              children: [
                                { id: 'w-announcement', name: 'announcement', type: 'component' },
                                { id: 'w-active-members', name: 'active-members', type: 'component' },
                                { id: 'w-leaderboard', name: 'leaderboard', type: 'component' },
                              ],
                            },
                          ],
                        },
                      ],
                    },
                    { id: 'shell-footer', role: 'footer', type: 'container', children: [] },
                  ],
                },
              },
            },
          }),
        });
      }
      return Promise.resolve({
        status: 200,
        json: () => Promise.resolve({ data: { draft_version: 2 } }),
      });
    });

    app = new LiveDesignerApp();
  });

  it('initializes sortables across sections, inner sections and column widget containers', async () => {
    await app.open();
    expect(app.canvasSortables.length).toBeGreaterThanOrEqual(4);
  });

  it('renders rich icons and localized labels in component tree for inner widgets', async () => {
    await app.open();
    const tree = document.querySelector('#designer-tree-container');
    expect(tree.innerHTML).toContain('Kahraman Alanı');
    expect(tree.innerHTML).toContain('Tartışma Akışı');
    expect(tree.innerHTML).toContain('Kategori Listesi');
    expect(tree.innerHTML).toContain('fa-star');
    expect(tree.innerHTML).toContain('fa-comments');
    expect(tree.innerHTML).toContain('fa-folder-tree');
  });

  it('handles widget reordering inside the same column', async () => {
    await app.open();

    const colContentEl = document.querySelector('[data-shell-container="col-content"]');
    const categoriesEl = document.querySelector('[data-shell-widget="w-categories"]');

    app.handleCanvasWidgetMove({
      item: categoriesEl,
      from: colContentEl,
      to: colContentEl,
      newIndex: 0,
      oldIndex: 1,
    });

    const colNode = app.draft.documents.shell.nodes[1].children[1].children[0];
    expect(colNode.children[0].id).toBe('w-categories');
    expect(colNode.children[1].id).toBe('w-overview');
    expect(app.hasChanges).toBe(true);
  });

  it('handles moving a widget across columns from sidebar to content', async () => {
    await app.open();

    const colSidebarEl = document.querySelector('[data-shell-container="col-sidebar"]');
    const colContentEl = document.querySelector('[data-shell-container="col-content"]');
    const announcementEl = document.querySelector('[data-shell-widget="w-announcement"]');

    app.handleCanvasWidgetMove({
      item: announcementEl,
      from: colSidebarEl,
      to: colContentEl,
      newIndex: 0,
      oldIndex: 0,
    });

    const contentColNode = app.draft.documents.shell.nodes[1].children[1].children[0];
    const sidebarColNode = app.draft.documents.shell.nodes[1].children[1].children[1];

    expect(contentColNode.children[0].id).toBe('w-announcement');
    expect(sidebarColNode.children.find((c) => c.id === 'w-announcement')).toBeUndefined();
    expect(app.hasChanges).toBe(true);
  });

  it('handles inner content sections reordering', async () => {
    await app.open();

    const mainEl = document.querySelector('#main-content');
    const secHero = document.querySelector('[data-builder-section="sec-hero"]');
    const secMain = document.querySelector('[data-builder-section="sec-main"]');

    mainEl.insertBefore(secMain, secHero);

    app.handleCanvasInnerSectionMove({});

    const mainNode = app.draft.documents.shell.nodes[1];
    expect(mainNode.children[0].id).toBe('sec-main');
    expect(mainNode.children[1].id).toBe('sec-hero');
    expect(app.hasChanges).toBe(true);
  });

  it('synchronizes canvas widgets from draft tree in syncCanvasFromDraft', async () => {
    await app.open();

    const colContent = app.draft.documents.shell.nodes[1].children[1].children[0];
    colContent.children = [
      { id: 'w-categories', name: 'category-list', type: 'component' },
      { id: 'w-overview', name: 'forum-overview', type: 'component' },
    ];

    app.syncCanvasFromDraft();

    const colContentEl = document.querySelector('[data-shell-container="col-content"]');
    const widgets = Array.from(colContentEl.querySelectorAll('.builder-widget-wrapper'));
    expect(widgets[0].dataset.shellWidget).toBe('w-categories');
    expect(widgets[1].dataset.shellWidget).toBe('w-overview');
  });
});
