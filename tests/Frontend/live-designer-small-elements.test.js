import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { LiveDesignerApp } from '../../themes/default/assets/js/builder/live-designer.js';

describe('LiveDesignerApp Small Elements Drag and Drop', () => {
  let app;

  beforeEach(() => {
    document.body.className = '';
    document.body.innerHTML = `
      <div class="layout-sidebar" data-layout="sidebar">
        <nav class="layout-sidebar__nav" id="sidebar-nav">
          <div class="sidebar-nav__section" data-section-id="sec-explore">
            <span class="sidebar-nav__section-title">Keşfet</span>
            <ul class="sidebar-nav__list">
              <li class="sidebar-nav__item">
                <a href="/threads" data-nav-key="threads">Tartışmalar</a>
              </li>
              <li class="sidebar-nav__item">
                <a href="/categories" data-nav-key="categories">Kategoriler</a>
              </li>
            </ul>
          </div>
          <div class="sidebar-nav__section" data-section-id="sec-community">
            <span class="sidebar-nav__section-title">Topluluk</span>
            <ul class="sidebar-nav__list">
              <li class="sidebar-nav__item">
                <a href="/members" data-nav-key="members">Üyeler</a>
              </li>
            </ul>
          </div>
        </nav>
        <div class="layout-sidebar__content">
          <div id="site-header" data-shell-section="shell-header">Header</div>
          <main id="main-content" data-shell-section="shell-main">Main</main>
          <footer id="site-footer" data-shell-section="shell-footer">
            <div class="site-footer__grid" data-shell-container="footer-columns">
              <div class="site-footer__col" data-shell-col="brand">
                <div class="footer-brand">Brand Logo</div>
                <p class="footer-desc">Description</p>
              </div>
              <div class="site-footer__col" data-shell-col="links">
                <h3>Bağlantılar</h3>
                <ul class="footer-nav-list">
                  <li><a href="/about">Hakkımızda</a></li>
                  <li><a href="/privacy">Gizlilik</a></li>
                  <li><a href="/terms">Kullanım Şartları</a></li>
                </ul>
              </div>
              <div class="site-footer__col" data-shell-col="newsletter">
                <div class="footer-newsletter">Newsletter Box</div>
              </div>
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
           data-catalog-url="/api/v1/forum-design/catalog"
           data-drafts-url="/api/v1/forum-design/drafts"
           data-categories-url="/api/v1/categories"
           data-i18n='{"drag_footer_col":"Sütunu Taşı","drag_sidebar_section":"Bölümü Taşı","drag_link":"Bağlantıyı Taşı"}'>
        <div class="live-designer-panel__header">
          <button type="button" id="btn-designer-dock" class="live-designer-panel__dock"></button>
          <button type="button" data-live-designer-close class="live-designer-panel__close"></button>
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

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/catalog')) {
        return Promise.resolve({ json: () => Promise.resolve({ data: [] }) });
      }
      if (url.includes('/drafts')) {
        return Promise.resolve({
          json: () => Promise.resolve({
            data: {
              id: 1,
              draft_version: 1,
              settings: {},
              documents: {
                shell: {
                  nodes: [
                    { id: 'shell-header', role: 'header', type: 'container', children: [] },
                    { id: 'shell-main', role: 'main', type: 'container', children: [] },
                    { id: 'shell-footer', role: 'footer', type: 'container', children: [] },
                  ],
                },
              },
            },
          }),
        });
      }
      return Promise.resolve({ json: () => Promise.resolve({}) });
    });
  });

  afterEach(() => {
    if (app) {
      app.close();
    }
    vi.restoreAllMocks();
  });

  it('injects drag handles into footer columns and footer link items', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const cols = document.querySelectorAll('.site-footer__col');
    expect(cols.length).toBe(3);
    cols.forEach((col) => {
      const colHandle = col.querySelector(':scope > .footer-col-drag-handle');
      expect(colHandle).not.toBeNull();
      expect(colHandle.title).toBe('Sütunu Taşı');
    });

    const footerLinks = document.querySelectorAll('.footer-nav-list > li');
    expect(footerLinks.length).toBe(3);
    footerLinks.forEach((li) => {
      const linkHandle = li.querySelector(':scope > .builder-drag-handle');
      expect(linkHandle).not.toBeNull();
    });

    const sidebarSecTitles = document.querySelectorAll('.sidebar-nav__section-title');
    sidebarSecTitles.forEach((title) => {
      const secHandle = title.querySelector('.sidebar-section-drag-handle');
      expect(secHandle).not.toBeNull();
      expect(secHandle.title).toBe('Bölümü Taşı');
    });
  });

  it('saves reordered footer links correctly in draft settings', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const list = document.querySelector('.footer-nav-list');
    const firstLi = list.children[0];
    const thirdLi = list.children[2];
    list.insertBefore(thirdLi, firstLi);

    app.handleCanvasFooterLinkMove({ to: list });

    expect(app.draft.settings.footer_links).toEqual({ links: ['/terms', '/about', '/privacy'] });
    expect(app.hasChanges).toBe(true);
  });

  it('saves reordered sidebar sections correctly in draft settings', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const sidebarNav = document.querySelector('#sidebar-nav');
    const firstSec = sidebarNav.children[0];
    const secondSec = sidebarNav.children[1];
    sidebarNav.insertBefore(secondSec, firstSec);

    app.handleSidebarSectionMove({ to: sidebarNav });

    expect(app.draft.settings.sidebar_sections_order).toEqual(['Topluluk', 'Keşfet']);
    expect(app.hasChanges).toBe(true);
  });

  it('prevents navigation on link clicks while designer mode is open', async () => {
    app = new LiveDesignerApp();
    await app.open();

    const link = document.querySelector('.footer-nav-list a');
    const clickEvent = new MouseEvent('click', { bubbles: true, cancelable: true });

    link.dispatchEvent(clickEvent);
    expect(clickEvent.defaultPrevented).toBe(true);
  });
});
