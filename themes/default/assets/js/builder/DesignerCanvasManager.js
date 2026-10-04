import { DesignerCanvasHandles } from './DesignerCanvasHandles.js';

export class DesignerCanvasManager {
  constructor(options = {}) {
    this.sortableAdapter = options.sortableAdapter;
    this.apiClient = options.apiClient;
    this.canvasSortables = [];
  }

  async initCanvasSortables(callbacks = {}) {
    this.destroyCanvasSortables();
    const sectionsContainer = document.querySelector('.layout-sidebar__content') || document.body;
    if (sectionsContainer) {
      const sectionSortable = await this.sortableAdapter.makeSortable(sectionsContainer, 'canvas-sections', {
        draggable: '[data-shell-section]',
        handle: '.section-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable], .live-designer-panel, .theme-customizer-panel, .spotlight-backdrop, .notification-drawer, script, style, link, meta',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onSectionMove?.(evt),
      });
      if (sectionSortable) this.canvasSortables.push(sectionSortable);
    }

    const mainContent = document.querySelector('.site-main, [data-shell-section="shell-main"]') || document.querySelector('#main-content');
    if (mainContent) {
      const innerSectionsSortable = await this.sortableAdapter.makeSortable(mainContent, 'canvas-inner-sections', {
        draggable: '[data-builder-section]',
        handle: '.inner-section-drag-handle, .builder-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable], .builder-widget-wrapper',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onInnerSectionMove?.(evt),
      });
      if (innerSectionsSortable) this.canvasSortables.push(innerSectionsSortable);
    }

    const statsGrid = document.querySelector('.statistics-grid');
    if (statsGrid) {
      const statsSortable = await this.sortableAdapter.makeSortable(statsGrid, 'canvas-stats-items', {
        draggable: '.stat-metric-card',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onStatsItemMove?.(evt),
      });
      if (statsSortable) this.canvasSortables.push(statsSortable);
    }

    const catGrids = document.querySelectorAll('.category-grid');
    for (const grid of catGrids) {
      const catSortable = await this.sortableAdapter.makeSortable(grid, 'canvas-categories', {
        draggable: '.category-card',
        handle: '.category-card__drag-handle, .category-drag-handle, .category-card__icon',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onCanvasCategoryMove?.(evt),
      });
      if (catSortable) this.canvasSortables.push(catSortable);
    }

    const colContainers = document.querySelectorAll('[data-shell-container], [data-builder-col], .builder-column');
    for (const col of colContainers) {
      if (col.classList.contains('site-footer__grid') || col.dataset.shellContainer === 'footer-columns') continue;
      const widgetSortable = await this.sortableAdapter.makeSortable(col, 'builder-widgets', {
        group: {
          name: 'builder-widgets',
          pull: true,
          put: (to) => {
            const el = to.el;
            return el.matches('[data-shell-container], [data-builder-col], .builder-column')
              && !el.matches('.site-footer__grid, .site-header__inner, #sidebar-nav, .site-footer__col, .site-footer, .site-header');
          },
        },
        draggable: '.builder-widget-wrapper, [data-shell-widget], .designer-catalog-item',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onAdd: (evt) => callbacks.onCatalogDrop?.(evt),
        onEnd: (evt) => {
          if (evt.from !== evt.to || (evt.from && !evt.from.id.includes('catalog'))) {
            callbacks.onCanvasWidgetMove?.(evt);
          }
        },
      });
      if (widgetSortable) this.canvasSortables.push(widgetSortable);
    }

    const headerInner = document.querySelector('.site-header__inner');
    if (headerInner) {
      const headerSortable = await this.sortableAdapter.makeSortable(headerInner, 'canvas-header-items', {
        draggable: '.site-header__brand, .site-header__search, .site-header__nav, .navbar, .site-header__utilities',
        handle: '.builder-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onHeaderItemMove?.(evt),
      });
      if (headerSortable) this.canvasSortables.push(headerSortable);
    }

    const footerGrid = document.querySelector('.site-footer__grid');
    if (footerGrid) {
      const footerSortable = await this.sortableAdapter.makeSortable(footerGrid, 'canvas-footer-cols', {
        draggable: '.site-footer__col',
        handle: '.footer-col-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onFooterColMove?.(evt),
      });
      if (footerSortable) this.canvasSortables.push(footerSortable);

      const footerCols = footerGrid.querySelectorAll('.site-footer__col');
      for (const col of footerCols) {
        const innerSortable = await this.sortableAdapter.makeSortable(col, 'canvas-footer-inner', {
          draggable: '> div, .footer-brand, .footer-desc, .footer-newsletter',
          handle: '.footer-block-drag-handle, .builder-drag-handle',
          ghostClass: 'designer-canvas-ghost',
          chosenClass: 'designer-canvas-chosen',
          onEnd: (evt) => callbacks.onFooterInnerMove?.(evt),
        });
        if (innerSortable) this.canvasSortables.push(innerSortable);
      }
    }

    const footerNavLists = document.querySelectorAll('.footer-nav-list');
    for (const navList of footerNavLists) {
      const linksSortable = await this.sortableAdapter.makeSortable(navList, 'canvas-footer-links', {
        draggable: 'li',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: '',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onFooterLinkMove?.(evt),
      });
      if (linksSortable) this.canvasSortables.push(linksSortable);
    }

    const sidebarNav = document.querySelector('#sidebar-nav');
    if (sidebarNav) {
      const sidebarSecSortable = await this.sortableAdapter.makeSortable(sidebarNav, 'sidebar-sections', {
        draggable: '.sidebar-nav__section',
        handle: '.sidebar-section-drag-handle, .sidebar-nav__section-title',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: '.sidebar-nav__list, .sidebar-nav__item, input, button',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onSidebarSectionMove?.(evt),
      });
      if (sidebarSecSortable) this.canvasSortables.push(sidebarSecSortable);
    }

    const sidebarNavLists = document.querySelectorAll('.sidebar-nav__list');
    for (const navList of sidebarNavLists) {
      const navSortable = await this.sortableAdapter.makeSortable(navList, 'sidebar-nav', {
        draggable: '.sidebar-nav__item',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: '',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onSidebarNavMove?.(evt),
      });
      if (navSortable) this.canvasSortables.push(navSortable);
    }

    const headerNav = document.querySelector('.site-header__nav, .navbar.site-header__nav');
    if (headerNav) {
      const navSortable = await this.sortableAdapter.makeSortable(headerNav, 'canvas-header-nav', {
        draggable: '[data-nav-item-id], .dropdown, .site-header__nav-link',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: '',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onHeaderNavMove?.(evt),
      });
      if (navSortable) this.canvasSortables.push(navSortable);
    }

    const listItems = document.querySelectorAll('[data-item-id]');
    const listParents = new Set();
    listItems.forEach((item) => {
      if (item.parentElement) listParents.add(item.parentElement);
    });
    for (const parent of listParents) {
      const itemsSortable = await this.sortableAdapter.makeSortable(parent, 'canvas-manual-items', {
        draggable: '[data-item-id]',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => callbacks.onListItemMove?.(evt),
      });
      if (itemsSortable) this.canvasSortables.push(itemsSortable);
    }
  }

  destroyCanvasSortables() {
    if (Array.isArray(this.canvasSortables)) {
      for (const inst of this.canvasSortables) {
        try {
          if (inst && typeof inst.destroy === 'function') {
            inst.destroy();
          }
        } catch (_) {}
      }
    }
    this.canvasSortables = [];
  }

  injectCanvasDragHandles(callbacks = {}) {
    DesignerCanvasHandles.injectCanvasDragHandles(callbacks);
  }

  removeCanvasDragHandles() {
    DesignerCanvasHandles.removeCanvasDragHandles();
  }

  injectCanvasAddButtons(onOpenPicker) {
    DesignerCanvasHandles.injectCanvasAddButtons(onOpenPicker);
  }
}
