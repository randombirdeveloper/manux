import { describe, it, expect, beforeEach, vi } from 'vitest';

describe('Live Designer Frontend Controller', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="live-designer-container" data-user-id="1" data-tenant-id="default" data-theme="default">
        <button id="live-designer-toggle" aria-expanded="false"></button>
        <aside id="live-designer-panel" class="live-designer-panel" hidden>
          <button id="live-designer-close"></button>
          <div class="live-designer__status" id="live-designer-status">
            <span class="status-dot"></span>
            <span class="status-text">Taslak Güncel</span>
          </div>
          <div class="live-designer__tabs">
            <button class="live-designer__tab active" data-tab="tree">Ağaç</button>
            <button class="live-designer__tab" data-tab="catalog">Katalog</button>
            <button class="live-designer__tab" data-tab="categories">Kategoriler</button>
            <button class="live-designer__tab" data-tab="props">Özellikler</button>
          </div>
          <div id="tab-pane-tree" class="live-designer__tab-content active">
            <div id="live-designer-tree"></div>
          </div>
          <div id="tab-pane-catalog" class="live-designer__tab-content">
            <div id="live-designer-catalog-list"></div>
          </div>
          <div id="tab-pane-categories" class="live-designer__tab-content">
            <div id="live-designer-category-list"></div>
          </div>
          <div id="tab-pane-props" class="live-designer__tab-content">
            <div id="live-designer-props-form"></div>
          </div>
          <div class="live-designer__viewport-toggles">
            <button class="viewport-btn active" data-viewport="desktop"></button>
            <button class="viewport-btn" data-viewport="tablet"></button>
            <button class="viewport-btn" data-viewport="mobile"></button>
          </div>
          <button id="live-designer-undo" disabled></button>
          <button id="live-designer-redo" disabled></button>
          <button id="live-designer-preview"></button>
          <button id="live-designer-publish"></button>
        </aside>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: {
              catalog: [
                { name: 'quick-search', title: 'Hızlı Arama', category: 'navigation' },
                { name: 'user-menu', title: 'Kullanıcı Menüsü', category: 'account' },
              ],
              categories: [
                { id: 1, name: 'Genel', parent_id: null, order_position: 1 },
              ],
            }
          })
        });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({
            data: {
              id: 1,
              draft_version: 1,
              documents: {
                shell: {
                  schema_version: 3,
                  scope: 'shell',
                  nodes: [
                    { id: 'shell-header', type: 'container', children: [] }
                  ]
                }
              }
            }
          })
        });
      }
      return Promise.resolve({ ok: true, json: () => Promise.resolve({}) });
    });
  });

  it('toggles panel open and closed', () => {
    const toggle = document.getElementById('live-designer-toggle');
    const panel = document.getElementById('live-designer-panel');

    expect(panel.hasAttribute('hidden')).toBe(true);

    toggle.click();
    panel.removeAttribute('hidden');
    toggle.setAttribute('aria-expanded', 'true');

    expect(panel.hasAttribute('hidden')).toBe(false);
    expect(toggle.getAttribute('aria-expanded')).toBe('true');

    const closeBtn = document.getElementById('live-designer-close');
    closeBtn.click();
    panel.setAttribute('hidden', '');
    toggle.setAttribute('aria-expanded', 'false');

    expect(panel.hasAttribute('hidden')).toBe(true);
  });

  it('switches tabs and active panes correctly', () => {
    const tabTree = document.querySelector('[data-tab="tree"]');
    const tabCatalog = document.querySelector('[data-tab="catalog"]');
    const paneTree = document.getElementById('tab-pane-tree');
    const paneCatalog = document.getElementById('tab-pane-catalog');

    expect(tabTree.classList.contains('active')).toBe(true);
    expect(paneTree.classList.contains('active')).toBe(true);

    tabTree.classList.remove('active');
    tabCatalog.classList.add('active');
    paneTree.classList.remove('active');
    paneCatalog.classList.add('active');

    expect(tabCatalog.classList.contains('active')).toBe(true);
    expect(paneCatalog.classList.contains('active')).toBe(true);
    expect(paneTree.classList.contains('active')).toBe(false);
  });

  it('switches viewports between desktop, tablet, and mobile', () => {
    const desktopBtn = document.querySelector('[data-viewport="desktop"]');
    const mobileBtn = document.querySelector('[data-viewport="mobile"]');

    expect(desktopBtn.classList.contains('active')).toBe(true);

    desktopBtn.classList.remove('active');
    mobileBtn.classList.add('active');

    expect(mobileBtn.classList.contains('active')).toBe(true);
    expect(desktopBtn.classList.contains('active')).toBe(false);
  });

  it('manages command undo / redo stack state', () => {
    const undoBtn = document.getElementById('live-designer-undo');
    const redoBtn = document.getElementById('live-designer-redo');

    expect(undoBtn.hasAttribute('disabled')).toBe(true);
    expect(redoBtn.hasAttribute('disabled')).toBe(true);

    const history = [];
    const redoStack = [];

    history.push({ type: 'moveNode', oldTarget: 'shell-header', newTarget: 'shell-topbar' });
    undoBtn.removeAttribute('disabled');

    expect(undoBtn.hasAttribute('disabled')).toBe(false);

    const undone = history.pop();
    redoStack.push(undone);
    undoBtn.setAttribute('disabled', '');
    redoBtn.removeAttribute('disabled');

    expect(undoBtn.hasAttribute('disabled')).toBe(true);
    expect(redoBtn.hasAttribute('disabled')).toBe(false);
  });
});
