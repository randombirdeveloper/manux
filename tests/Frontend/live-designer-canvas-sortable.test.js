import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Canvas Sortable and Status Features', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div id="site-header" data-shell-section="shell-header">Header</div>
      <main id="main-content" data-shell-section="shell-main">Main</main>
      <div id="stats" data-shell-section="shell-stats">Stats</div>
      <footer id="site-footer" data-shell-section="shell-footer">
        <div class="site-footer__grid" data-shell-container="footer-columns">
          <div class="site-footer__col" data-shell-col="brand">Brand Col</div>
          <div class="site-footer__col" data-shell-col="links">Links Col</div>
          <div class="site-footer__col" data-shell-col="newsletter">Newsletter Col</div>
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
           data-categories-url="/api/v1/categories">
        <div class="live-designer-panel__header">
          <div class="live-designer-panel__header-left">
            <div class="live-designer-panel__brand">
              <i class="fa-solid fa-wand-magic-sparkles live-designer-panel__brand-icon"></i>
              <h3 id="live-designer-title" class="live-designer-panel__title">Live Designer</h3>
            </div>
          </div>
          <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved">
              <i class="fa-solid fa-circle-check"></i>
              <span>Kaydedildi</span>
            </span>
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
          json: () => Promise.resolve({ data: [{ name: 'quick-search', icon: 'fa-magnifying-glass' }] }),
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
      if (url.includes('/drafts/1/preview')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            preview_url: 'http://localhost:8080/?live_preview=1&token=sample-token',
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

    app = new LiveDesignerApp();
  });

  afterEach(() => {
    if (app) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('updates save status badge dataset and inner icon with animated classes', () => {
    app.setSaveStatus('saving', 'Kaydediliyor...');
    const badge = document.querySelector('#designer-save-status');
    expect(badge.dataset.status).toBe('saving');
    expect(badge.innerHTML).toContain('fa-spinner');
    expect(badge.textContent).toContain('Kaydediliyor...');

    app.setSaveStatus('saved', 'Kaydedildi');
    expect(badge.dataset.status).toBe('saved');
    expect(badge.innerHTML).toContain('fa-circle-check');
  });

  it('initializes canvas sortables and opens panel when toggled', async () => {
    await app.open();
    expect(app.isOpen).toBe(true);
    expect(document.body.classList.contains('live-designer-open')).toBe(true);
    expect(app.canvasSortables.length).toBeGreaterThanOrEqual(1);

    app.close();
    expect(app.isOpen).toBe(false);
    expect(document.body.classList.contains('live-designer-open')).toBe(false);
    expect(app.canvasSortables.length).toBe(0);
  });

  it('reorders shell nodes when canvas sections are rearranged', async () => {
    await app.open();

    const header = document.querySelector('#site-header');
    const footer = document.querySelector('#site-footer');
    document.body.insertBefore(footer, header);

    app.handleCanvasSectionMove();

    const reorderedIds = app.draft.documents.shell.nodes.map((n) => n.id);
    expect(reorderedIds[0]).toBe('shell-footer');
    expect(reorderedIds[1]).toBe('shell-header');
    expect(app.hasChanges).toBe(true);
  });

  it('reorders footer columns when canvas footer cols move', async () => {
    await app.open();

    const footerGrid = document.querySelector('.site-footer__grid');
    const cols = footerGrid.querySelectorAll('.site-footer__col');
    footerGrid.appendChild(cols[0]);

    app.handleCanvasFooterColMove();

    const footerNode = app.draft.documents.shell.nodes.find((n) => n.id === 'shell-footer');
    expect(footerNode.props.columns_order).toEqual(['links', 'newsletter', 'brand']);
    expect(app.hasChanges).toBe(true);
  });

  it('moves right-side canvas DOM when tree node move occurs', async () => {
    await app.open();

    app.handleNodeMove({
      nodeId: 'shell-footer',
      targetParentId: 'root',
      newIndex: 0,
      oldIndex: 3,
    });

    const firstSection = document.body.querySelector('[data-shell-section]');
    expect(firstSection.id).toBe('site-footer');
    expect(app.draft.documents.shell.nodes[0].id).toBe('shell-footer');
  });

  it('saves draft automatically before opening preview if changes exist', async () => {
    await app.open();
    app.hasChanges = true;
    const saveSpy = vi.spyOn(app, 'saveDraft');
    const openSpy = vi.spyOn(window, 'open').mockImplementation(() => ({ closed: false }));

    await app.preview();

    expect(saveSpy).toHaveBeenCalled();
    expect(openSpy).toHaveBeenCalledWith(expect.stringContaining('live_preview=1'), '_blank');
  });
});
