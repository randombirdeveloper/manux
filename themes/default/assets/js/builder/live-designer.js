import { SortableAdapter } from './sortable-adapter.js';

export class LiveDesignerApp {
  constructor() {
    this.panel = document.querySelector('#live-designer-panel');
    this.toggleBtn = document.querySelector('#live-designer-toggle');
    if (!this.panel || !this.toggleBtn) return;

    this.tenantId = this.panel.dataset.tenantId || 'default';
    this.theme = this.panel.dataset.theme || 'default';
    this.canPublish = this.panel.dataset.canPublish === 'true';
    this.canCategory = this.panel.dataset.canCategory === 'true';

    this.isOpen = false;
    this.currentViewport = 'desktop';
    this.activeTab = 'tree';

    this.draft = null;
    this.catalog = [];
    this.undoStack = [];
    this.redoStack = [];
    this.maxHistory = 100;
    this.hasChanges = false;
    this.isSaving = false;
    this.saveTimeout = null;
    this.canvasSortables = [];
    this.selectedNodeId = null;

    this.sortableAdapter = new SortableAdapter({
      onMove: (moveData) => this.handleNodeMove(moveData),
      canDrop: (componentName, targetRole) => this.validateDrop(componentName, targetRole),
    });

    this.catalogEndpoint = this.panel?.dataset?.catalogUrl || window.__appConfig?.api?.designCatalog || '';
    this.draftsEndpoint = this.panel?.dataset?.draftsUrl || window.__appConfig?.api?.designDrafts || '';
    this.categoriesEndpoint = this.panel?.dataset?.categoriesUrl || window.__appConfig?.api?.categories || '';

    if (this.panel?.dataset?.i18n) {
      try {
        window.ForumDesignerI18n = Object.assign({}, window.ForumDesignerI18n || {}, JSON.parse(this.panel.dataset.i18n));
      } catch (_) {}
    }

    const isSidebarLayout = Boolean(document.querySelector('.layout-sidebar, [data-layout="sidebar"]'));
    let savedDock = null;
    try {
      savedDock = localStorage.getItem('live_designer_dock');
    } catch (_) {}
    this.dockPosition = (savedDock === 'right' || savedDock === 'left') ? savedDock : (isSidebarLayout ? 'right' : 'left');

    this.init();
  }

  draftUrl(action = '') {
    const base = this.draftsEndpoint ? `${this.draftsEndpoint}/${encodeURIComponent(String(this.draft?.id || 0))}` : '';
    return action ? `${base}/${action}` : base;
  }

  init() {
    this.bindEvents();
    this.applyDockPosition();
    window.liveDesignerApp = this;
  }

  toggleDock() {
    this.setDockPosition(this.dockPosition === 'left' ? 'right' : 'left');
  }

  setDockPosition(pos) {
    this.dockPosition = pos;
    try {
      localStorage.setItem('live_designer_dock', pos);
    } catch (_) {}
    this.applyDockPosition();
  }

  applyDockPosition() {
    if (!this.panel) return;
    const isRight = this.dockPosition === 'right';
    this.panel.classList.toggle('live-designer-panel--dock-right', isRight);
    if (this.isOpen) {
      document.body.classList.toggle('designer-dock-right', isRight);
    }
    const dockBtn = this.panel.querySelector('#btn-designer-dock, [data-live-designer-dock]');
    if (dockBtn) {
      const tooltip = isRight
        ? (window.ForumDesignerI18n?.dock_left_tooltip || 'Paneli Sola Sabitle')
        : (window.ForumDesignerI18n?.dock_right_tooltip || 'Paneli Sağa Sabitle');
      dockBtn.title = tooltip;
      dockBtn.setAttribute('aria-label', tooltip);
    }
  }

  bindEvents() {
    this.toggleBtn.addEventListener('click', () => this.toggle());

    const dockBtn = this.panel.querySelector('#btn-designer-dock, [data-live-designer-dock]');
    if (dockBtn) {
      dockBtn.addEventListener('click', () => this.toggleDock());
    }

    const closeBtn = this.panel.querySelector('[data-live-designer-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => this.close());
    }

    this.panel.querySelectorAll('.viewport-btn').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const vp = e.currentTarget.dataset.viewport;
        this.setViewport(vp);
      });
    });

    const undoBtn = this.panel.querySelector('#btn-designer-undo');
    const redoBtn = this.panel.querySelector('#btn-designer-redo');
    if (undoBtn) undoBtn.addEventListener('click', () => this.undo());
    if (redoBtn) redoBtn.addEventListener('click', () => this.redo());

    this.panel.querySelectorAll('.designer-tab-btn').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const tab = e.currentTarget.dataset.tab;
        this.switchTab(tab);
      });
    });

    const publishBtn = this.panel.querySelector('#btn-designer-publish');
    if (publishBtn) {
      publishBtn.addEventListener('click', () => this.publish());
    }

    const previewBtn = this.panel.querySelector('#btn-designer-preview');
    if (previewBtn) {
      previewBtn.addEventListener('click', () => this.preview());
    }

    document.addEventListener('keydown', (e) => {
      if (!this.isOpen) return;
      if (e.key === 'Escape') {
        this.close();
      } else if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.shiftKey) {
        e.preventDefault();
        this.undo();
      } else if ((e.ctrlKey || e.metaKey) && (e.key === 'y' || (e.key === 'z' && e.shiftKey))) {
        e.preventDefault();
        this.redo();
      }
    });

    const treeSearch = this.panel.querySelector('#designer-tree-search');
    if (treeSearch) {
      treeSearch.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase().trim();
        this.filterTreeNodes(query);
      });
    }

    const catalogSearch = this.panel.querySelector('#designer-catalog-search');
    if (catalogSearch) {
      catalogSearch.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase().trim();
        this.filterCatalogItems(query);
      });
    }

    document.addEventListener('click', (e) => {
      if (!this.isOpen) return;
      const link = e.target.closest('a');
      if (link && !link.closest('#live-designer-panel') && !link.closest('.live-preview-banner')) {
        e.preventDefault();
      }
      const widgetWrapper = e.target.closest('.builder-widget-wrapper');
      if (widgetWrapper && !e.target.closest('#live-designer-panel')) {
        const widgetId = widgetWrapper.dataset.shellWidget || widgetWrapper.dataset.widgetId || widgetWrapper.id;
        if (widgetId) {
          this.selectNode(widgetId);
        }
      }
    });
  }

  async toggle() {
    if (this.isOpen) {
      this.close();
    } else {
      await this.open();
    }
  }

  async open() {
    this.isOpen = true;
    this.panel.classList.remove('hidden');
    this.toggleBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('live-designer-open');
    this.applyDockPosition();

    const themePanel = document.querySelector('#theme-customizer-panel');
    if (themePanel && !themePanel.classList.contains('hidden')) {
      const themeClose = themePanel.querySelector('[data-theme-customizer-close]');
      if (themeClose) themeClose.click();
    }

    if (!this.draft) {
      await this.loadInitialData();
    }
    this.injectCanvasDragHandles();
    await this.initCanvasSortables();
  }

  close() {
    this.isOpen = false;
    this.destroyCanvasSortables();
    this.removeCanvasDragHandles();
    this.clearSelection();
    this.panel.classList.add('hidden');
    this.toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('live-designer-open');
    document.body.classList.remove('designer-dock-right');
    this.setViewport('desktop');
  }

  setViewport(viewport) {
    this.currentViewport = viewport;
    this.panel.querySelectorAll('.viewport-btn').forEach((b) => {
      b.classList.toggle('active', b.dataset.viewport === viewport);
    });

    const canvas = document.querySelector('#page-canvas-wrapper') || document.querySelector('.layout-sidebar__content') || document.body;
    canvas.classList.remove('viewport-desktop', 'viewport-tablet', 'viewport-mobile');
    canvas.classList.add(`viewport-${viewport}`);
  }

  switchTab(tabName) {
    this.activeTab = tabName;
    this.panel.querySelectorAll('.designer-tab-btn').forEach((b) => {
      b.classList.toggle('active', b.dataset.tab === tabName);
    });
    this.panel.querySelectorAll('.designer-pane').forEach((p) => {
      p.classList.toggle('hidden', p.id !== `tab-pane-${tabName}`);
      p.classList.toggle('active', p.id === `tab-pane-${tabName}`);
    });
  }

  async loadInitialData() {
    try {
      this.setSaveStatus('loading', window.ForumDesignerI18n?.status_loading || '');
      const catalogEndpoint = this.catalogEndpoint;
      const draftsEndpoint = this.draftsEndpoint;
      if (!catalogEndpoint || !draftsEndpoint) return;
      const [catRes, draftRes] = await Promise.all([
        fetch(catalogEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()),
        fetch(draftsEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null),
      ]);

      this.catalog = Array.isArray(catRes.data) ? catRes.data : (catRes.data?.catalog || []);
      if (draftRes && draftRes.data) {
        this.draft = draftRes.data;
      } else {
        const createRes = await fetch(draftsEndpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ tenant_id: this.tenantId, theme: this.theme }),
        }).then((r) => r.json());
        this.draft = createRes.data || { draft_version: 1, documents: { shell: { nodes: [] } } };
      }

      this.renderTree();
      this.renderCatalog();
      if (this.canCategory) {
        this.renderCategories();
      }
      this.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '');
    } catch (err) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    }
  }

  renderTree() {
    const container = this.panel.querySelector('#designer-tree-container');
    if (!container) return;

    const shellDoc = this.draft?.documents?.shell || { nodes: [] };
    const nodes = shellDoc.nodes || [];

    if (nodes.length === 0) {
      container.innerHTML = `<p class="text-xs text-muted p-2">${window.ForumDesignerI18n?.empty_nodes || ''}</p>`;
      return;
    }

    container.innerHTML = this.buildTreeHtml(nodes);

    const treeLists = container.querySelectorAll('.designer-tree-branch');
    treeLists.forEach((list) => {
      this.sortableAdapter.makeSortable(list, 'designer-tree');
    });

    container.querySelectorAll('.designer-tree-node').forEach((nodeEl) => {
      nodeEl.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = nodeEl.dataset.nodeId;
        if (nodeId) {
          this.selectNode(nodeId);
        }
      });
    });

    if (this.selectedNodeId) {
      const selectedEl = container.querySelector(`.designer-tree-node[data-node-id="${this.selectedNodeId}"]`);
      if (selectedEl) {
        selectedEl.classList.add('selected');
      }
    }
  }

  getNodeDisplayInfo(node) {
    const isContainer = node.type === 'container';
    const name = node.name || '';
    const role = node.role || '';
    const id = node.id || '';

    const iconMap = {
      hero: 'fa-star text-amber-400',
      blog_slider: 'fa-newspaper text-emerald-400',
      'blog-slider': 'fa-newspaper text-emerald-400',
      'forum-overview': 'fa-comments text-indigo-400',
      'category-list': 'fa-folder-tree text-blue-400',
      announcement: 'fa-scroll text-purple-400',
      'active-members': 'fa-users text-cyan-400',
      leaderboard: 'fa-trophy text-yellow-400',
      'forum-stats': 'fa-chart-pie text-rose-400',
      'header-brand': 'fa-font text-blue-400',
      'quick-search': 'fa-magnifying-glass text-indigo-400',
      'header-nav': 'fa-compass text-teal-400',
      'header-user-menu': 'fa-user-circle text-purple-400',
      'footer-columns': 'fa-table-columns text-slate-400',
      'custom-card': 'fa-id-card text-sky-400',
      'custom-accordion': 'fa-bars-staggered text-purple-400',
      'custom-text': 'fa-align-left text-emerald-400',
      'custom-image': 'fa-image text-amber-400',
      'custom-button': 'fa-hand-pointer text-indigo-400',
      'custom-link': 'fa-link text-blue-400',
      'custom-alert': 'fa-circle-exclamation text-rose-400',
      'custom-spacer': 'fa-arrows-up-down text-slate-400',
      'custom-divider': 'fa-minus text-slate-400',
      'custom-video': 'fa-video text-red-400',
      section: 'fa-layer-group text-brand-400',
      column: 'fa-columns text-sky-400',
      row: 'fa-grip-lines text-slate-400',
      header: 'fa-window-maximize text-blue-400',
      footer: 'fa-window-minimize text-slate-400',
      main: 'fa-table-cells-large text-indigo-400',
    };

    const icon = iconMap[name] || iconMap[role] || (isContainer ? 'fa-folder text-brand-500' : 'fa-cube text-brand-500');
    const keyName = name ? name.replace(/-/g, '_') : '';
    const label = window.ForumDesignerI18n?.[`widget_${keyName}`]
      || window.ForumDesignerI18n?.[id]
      || window.ForumDesignerI18n?.[role]
      || name || role || id;

    return { icon, label };
  }

  buildTreeHtml(nodes) {
    let html = '<ul class="designer-tree-branch space-y-1">';
    for (const node of nodes) {
      const isContainer = node.type === 'container';
      const hasChildren = isContainer && Array.isArray(node.children) && node.children.length > 0;
      const { icon, label } = this.getNodeDisplayInfo(node);
      const isSelected = node.id === this.selectedNodeId ? ' selected' : '';

      html += `
        <li class="designer-tree-item" data-node-id="${node.id}" data-type="${node.type}">
          <div class="designer-tree-node${isSelected}" data-node-id="${node.id}">
            <div class="flex items-center gap-2">
              <span class="designer-drag-handle"><i class="fa-solid fa-grip-vertical text-xs"></i></span>
              <i class="fa-solid ${icon} text-xs"></i>
              <span class="font-medium text-xs truncate max-w-[180px]" title="${label}">${label}</span>
            </div>
          </div>
          ${hasChildren ? this.buildTreeHtml(node.children) : ''}
        </li>
      `;
    }
    html += '</ul>';
    return html;
  }

  renderCatalog() {
    const list = this.panel.querySelector('#designer-catalog-list');
    if (!list) return;

    if (this.catalog.length === 0) {
      list.innerHTML = `<p class="text-xs text-muted col-span-2">${window.ForumDesignerI18n?.empty_catalog || ''}</p>`;
      return;
    }

    list.innerHTML = this.catalog.map((c) => {
      const keyName = c.name ? c.name.replace(/-/g, '_') : '';
      const label = window.ForumDesignerI18n?.[`widget_${keyName}`] || c.name;
      const icon = c.icon ? (c.icon.startsWith('fa-') ? c.icon : `fa-${c.icon}`) : 'fa-cube';
      return `
        <div class="designer-catalog-item" data-component-name="${c.name}">
          <div class="flex items-center gap-2 min-w-0">
            <i class="fa-solid ${icon} text-primary text-base"></i>
            <span class="font-semibold text-xs truncate max-w-full">${label}</span>
          </div>
          <button type="button" class="designer-catalog-add-btn" data-add-component="${c.name}" title="${window.ForumDesignerI18n?.add_widget || 'Ekle'}">
            <i class="fa-solid fa-plus text-[10px]"></i>
          </button>
        </div>
      `;
    }).join('');

    list.querySelectorAll('.designer-catalog-add-btn').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const compName = btn.dataset.addComponent;
        if (compName) {
          this.addComponentToColumn(compName);
        }
      });
    });

    this.sortableAdapter.makeSortable(list, 'builder-widgets', {
      group: {
        name: 'builder-widgets',
        pull: 'clone',
        put: false,
      },
      sort: false,
      draggable: '.designer-catalog-item',
      ghostClass: 'designer-sortable-ghost',
      handle: null,
    });
  }

  filterCatalogItems(query) {
    const items = this.panel.querySelectorAll('.designer-catalog-item');
    items.forEach((item) => {
      const text = item.textContent.toLowerCase();
      item.style.display = text.includes(query) ? '' : 'none';
    });
  }

  filterTreeNodes(query) {
    const items = this.panel.querySelectorAll('.designer-tree-item');
    items.forEach((item) => {
      const text = item.querySelector('.designer-tree-node')?.textContent.toLowerCase() || '';
      item.style.display = text.includes(query) ? '' : 'none';
    });
  }

  async renderCategories() {
    const container = this.panel.querySelector('#designer-category-tree');
    if (!container) return;

    try {
      const categoriesEndpoint = this.categoriesEndpoint;
      if (!categoriesEndpoint) return;
      const res = await fetch(categoriesEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json());
      const categories = res.data || [];
      container.innerHTML = `
        <ul class="designer-cat-list space-y-1">
          ${categories.map((cat) => `
            <li class="designer-tree-node" data-category-id="${cat.id}">
              <div class="flex items-center gap-2">
                <span class="designer-drag-handle"><i class="fa-solid fa-grip-vertical text-xs"></i></span>
                <i class="fa-solid fa-folder text-amber-500 text-xs"></i>
                <span>${cat.name}</span>
              </div>
            </li>
          `).join('')}
        </ul>
      `;
      const catList = container.querySelector('.designer-cat-list');
      if (catList) {
        this.sortableAdapter.makeSortable(catList, 'designer-categories');
      }
    } catch (e) {
      container.innerHTML = `<p class="text-xs text-muted">${window.ForumDesignerI18n?.categories_load_error || ''}</p>`;
    }
  }

  async initCanvasSortables() {
    this.destroyCanvasSortables();
    const sectionsContainer = document.querySelector('.layout-sidebar__content') || document.body;
    if (sectionsContainer) {
      const sectionSortable = await this.sortableAdapter.makeSortable(sectionsContainer, 'canvas-sections', {
        draggable: '[data-shell-section]',
        handle: '.section-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable], .live-designer-panel, .theme-customizer-panel, .spotlight-backdrop, .notification-drawer, .builder-widget-wrapper, .site-footer__col, .sidebar-nav__item, script, style, link, meta',
        preventOnFilter: false,
        onEnd: (evt) => this.handleCanvasSectionMove(evt),
      });
      if (sectionSortable) {
        this.canvasSortables.push(sectionSortable);
      }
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
        onEnd: (evt) => this.handleCanvasInnerSectionMove(evt),
      });
      if (innerSectionsSortable) {
        this.canvasSortables.push(innerSectionsSortable);
      }
    }

    const colContainers = document.querySelectorAll('[data-shell-container], [data-builder-col], .builder-column');
    for (const col of colContainers) {
      if (col.classList.contains('site-footer__grid') || col.dataset.shellContainer === 'footer-columns') continue;
      const widgetSortable = await this.sortableAdapter.makeSortable(col, 'builder-widgets', {
        group: {
          name: 'builder-widgets',
          pull: true,
          put: true,
        },
        draggable: '.builder-widget-wrapper, [data-shell-widget], .designer-catalog-item',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onAdd: (evt) => this.handleCatalogDrop(evt),
        onEnd: (evt) => {
          if (evt.from !== evt.to || (evt.from && !evt.from.id.includes('catalog'))) {
            this.handleCanvasWidgetMove(evt);
          }
        },
      });
      if (widgetSortable) {
        this.canvasSortables.push(widgetSortable);
      }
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
        onEnd: (evt) => this.handleCanvasHeaderItemMove(evt),
      });
      if (headerSortable) {
        this.canvasSortables.push(headerSortable);
      }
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
        onEnd: (evt) => this.handleCanvasFooterColMove(evt),
      });
      if (footerSortable) {
        this.canvasSortables.push(footerSortable);
      }

      const footerCols = footerGrid.querySelectorAll('.site-footer__col');
      for (const col of footerCols) {
        const innerSortable = await this.sortableAdapter.makeSortable(col, 'canvas-footer-inner', {
          draggable: '> div, .footer-brand, .footer-desc, .footer-newsletter',
          handle: '.footer-block-drag-handle, .builder-drag-handle',
          ghostClass: 'designer-canvas-ghost',
          chosenClass: 'designer-canvas-chosen',
          onEnd: (evt) => this.handleCanvasFooterInnerMove(evt),
        });
        if (innerSortable) {
          this.canvasSortables.push(innerSortable);
        }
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
        onEnd: (evt) => this.handleCanvasFooterLinkMove(evt),
      });
      if (linksSortable) {
        this.canvasSortables.push(linksSortable);
      }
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
        onEnd: (evt) => this.handleSidebarSectionMove(evt),
      });
      if (sidebarSecSortable) {
        this.canvasSortables.push(sidebarSecSortable);
      }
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
        onEnd: (evt) => this.handleSidebarNavMove(evt),
      });
      if (navSortable) {
        this.canvasSortables.push(navSortable);
      }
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

  injectCanvasDragHandles() {
    this.removeCanvasDragHandles();
    const handleHtml = '<span class="builder-drag-handle"><i class="fa-solid fa-grip-vertical"></i></span>';
    const targets = [
      '.site-header__brand',
      '.site-header__search',
      '.site-header__nav',
      '.navbar.site-header__nav',
      '.site-header__utilities',
      '.site-footer__col > div',
      '.site-footer__col > h3',
      '.site-footer__col > .footer-brand',
      '.site-footer__col > .footer-newsletter',
      '.footer-nav-list > li',
      '.builder-widget-wrapper',
      '.sidebar-nav__item',
    ];

    for (const selector of targets) {
      document.querySelectorAll(selector).forEach((el) => {
        if (!el.querySelector(':scope > .builder-drag-handle')) {
          el.insertAdjacentHTML('afterbegin', handleHtml);
        }
      });
    }

    document.querySelectorAll('.site-footer__col').forEach((col) => {
      if (!col.querySelector(':scope > .footer-col-drag-handle')) {
        const colBadge = document.createElement('span');
        colBadge.className = 'footer-col-drag-handle';
        colBadge.title = window.ForumDesignerI18n?.drag_footer_col || 'Sütunu Taşı';
        colBadge.innerHTML = '<i class="fa-solid fa-arrows-left-right"></i>';
        col.insertAdjacentElement('afterbegin', colBadge);
      }
    });

    document.querySelectorAll('.sidebar-nav__section-title').forEach((title) => {
      if (!title.querySelector(':scope > .sidebar-section-drag-handle')) {
        const secBadge = document.createElement('span');
        secBadge.className = 'sidebar-section-drag-handle';
        secBadge.title = window.ForumDesignerI18n?.drag_sidebar_section || 'Bölümü Taşı';
        secBadge.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        title.appendChild(secBadge);
      }
    });

    document.querySelectorAll('[data-builder-section]').forEach((sec) => {
      if (!sec.querySelector(':scope > .inner-section-drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'inner-section-drag-handle builder-drag-handle';
        handle.innerHTML = '<i class="fa-solid fa-grip-lines"></i>';
        sec.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('[data-shell-section]').forEach((sec) => {
      if (!sec.querySelector(':scope > .section-drag-handle')) {
        const secKey = sec.dataset.shellSection || '';
        let labelKey = 'drag_section';
        if (secKey.includes('header')) labelKey = 'section_header';
        else if (secKey.includes('main')) labelKey = 'section_main';
        else if (secKey.includes('stat')) labelKey = 'section_stats';
        else if (secKey.includes('footer')) labelKey = 'section_footer';
        const secLabel = window.ForumDesignerI18n?.[labelKey] || window.ForumDesignerI18n?.drag_section || 'Bölüm';
        const badge = document.createElement('span');
        badge.className = 'section-drag-handle';
        badge.innerHTML = `<i class="fa-solid fa-arrows-up-down-left-right"></i> <span>${secLabel}</span>`;
        sec.insertAdjacentElement('afterbegin', badge);
      }
    });
  }

  removeCanvasDragHandles() {
    document.querySelectorAll('.builder-drag-handle, .section-drag-handle, .footer-col-drag-handle, .sidebar-section-drag-handle, .inner-section-drag-handle').forEach((h) => h.remove());
  }

  handleSidebarSectionMove(evt) {
    const sidebarNav = evt?.to || evt?.target || document.querySelector('#sidebar-nav');
    if (!sidebarNav) return;
    const sections = Array.from(sidebarNav.querySelectorAll('.sidebar-nav__section'));
    const order = sections.map((sec) => sec.querySelector('.sidebar-nav__section-title')?.textContent?.trim() || '');

    if (this.draft) {
      if (!this.draft.settings) this.draft.settings = {};
      this.draft.settings.sidebar_sections_order = order;
      this.recordHistory();
      this.hasChanges = true;
      this.triggerAutoSave();
    }
  }

  handleCanvasFooterLinkMove(evt) {
    const list = evt?.to || evt?.target;
    if (!list) return;
    const links = Array.from(list.querySelectorAll('li')).map((li) => {
      const a = li.querySelector('a');
      return a ? (a.getAttribute('href') || a.textContent.trim()) : li.textContent.trim();
    });

    if (this.draft) {
      if (!this.draft.settings) this.draft.settings = {};
      if (!this.draft.settings.footer_links) this.draft.settings.footer_links = {};
      const colId = list.closest('.site-footer__col')?.dataset?.shellCol || 'default';
      this.draft.settings.footer_links[colId] = links;
      this.recordHistory();
      this.hasChanges = true;
      this.triggerAutoSave();
    }
  }

  handleSidebarNavMove(evt) {
    const list = evt?.to || evt?.target;
    if (!list) return;
    const items = Array.from(list.querySelectorAll('.sidebar-nav__item'));
    const order = items.map((item) => {
      const link = item.querySelector('[data-nav-key]');
      return link ? (link.dataset.navKey || link.getAttribute('href')) : item.textContent.trim();
    });

    if (this.draft) {
      if (!this.draft.settings) this.draft.settings = {};
      if (!this.draft.settings.sidebar_nav) this.draft.settings.sidebar_nav = {};
      const sectionEl = list.closest('.sidebar-nav__section');
      const sectionTitle = sectionEl?.querySelector('.sidebar-nav__section-title')?.textContent?.trim() || 'default';
      this.draft.settings.sidebar_nav[sectionTitle] = order;
      this.recordHistory();
      this.hasChanges = true;
      this.triggerAutoSave();
    }
  }

  handleCanvasSectionMove(evt) {
    const sectionsContainer = document.querySelector('.layout-sidebar__content') || document.body;
    const sectionEls = Array.from(sectionsContainer.querySelectorAll('[data-shell-section]'));
    const sectionKeys = sectionEls.map((el) => el.dataset.shellSection);
    this.reorderNodesBySectionKeys(sectionKeys);
    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCanvasInnerSectionMove(evt) {
    const mainEl = document.querySelector('.site-main, [data-shell-section="shell-main"]') || document.querySelector('#main-content');
    if (!mainEl || !this.draft?.documents?.shell?.nodes) return;
    const sectionEls = Array.from(mainEl.querySelectorAll('[data-builder-section]'));
    const sectionIds = sectionEls.map((el) => el.dataset.builderSection || el.dataset.shellSection || el.id);

    const findMainNode = (list) => {
      for (const item of list) {
        if (item.id === 'shell-main-container' || item.role === 'main') {
          return item;
        }
        if (Array.isArray(item.children)) {
          const found = findMainNode(item.children);
          if (found) return found;
        }
      }
      return null;
    };

    const mainNode = findMainNode(this.draft.documents.shell.nodes);
    if (mainNode && Array.isArray(mainNode.children)) {
      const sorted = [];
      for (const id of sectionIds) {
        const idx = mainNode.children.findIndex((n) => n.id === id);
        if (idx !== -1) {
          sorted.push(mainNode.children.splice(idx, 1)[0]);
        }
      }
      mainNode.children = [...sorted, ...mainNode.children];
    }

    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCanvasWidgetMove(evt) {
    const itemEl = evt?.item;
    if (!itemEl || !this.draft?.documents?.shell?.nodes) return;
    const widgetId = itemEl.dataset.shellWidget || itemEl.dataset.widgetId || itemEl.id;
    if (!widgetId) return;

    const toCol = evt.to;
    const targetColId = toCol ? (toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.id) : null;
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0;

    const nodes = this.draft.documents.shell.nodes;

    const findAndRemove = (list, id) => {
      for (let i = 0; i < list.length; i++) {
        if (list[i].id === id) {
          return list.splice(i, 1)[0];
        }
        if (Array.isArray(list[i].children)) {
          const found = findAndRemove(list[i].children, id);
          if (found) return found;
        }
      }
      return null;
    };

    const movedNode = findAndRemove(nodes, widgetId);
    if (!movedNode) return;

    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || [];
          item.children.splice(newIndex, 0, movedNode);
          return true;
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) {
          return true;
        }
      }
      return false;
    };

    if (!targetColId || !insertIntoCol(nodes, targetColId)) {
      nodes.push(movedNode);
    }

    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCatalogDrop(evt) {
    const droppedEl = evt?.item;
    const toCol = evt?.to;
    if (!droppedEl || !toCol) return;

    const compName = droppedEl.dataset.componentName || '';
    if (!compName) return;

    const targetColId = toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.id;
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0;

    const catalogItem = this.catalog.find((c) => c.name === compName) || {};
    const defaultProps = Object.assign({}, catalogItem.default_props || {});
    const uniqueId = `w_${compName.replace(/-/g, '_')}_${Date.now()}`;

    const newNode = {
      id: uniqueId,
      type: 'component',
      name: compName,
      props: defaultProps,
    };

    const nodes = this.draft.documents.shell.nodes;
    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || [];
          item.children.splice(newIndex, 0, newNode);
          return true;
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) {
          return true;
        }
      }
      return false;
    };

    if (targetColId) {
      insertIntoCol(nodes, targetColId);
    } else {
      nodes.push(newNode);
    }

    const previewHtml = this.renderWidgetPreviewHtml(newNode);
    const wrapper = document.createElement('div');
    wrapper.className = 'builder-widget-wrapper designer-selected';
    wrapper.dataset.shellWidget = uniqueId;
    wrapper.dataset.widgetId = uniqueId;
    wrapper.dataset.component = compName;
    wrapper.innerHTML = `<span class="builder-drag-handle"><i class="fa-solid fa-grip-vertical"></i></span>${previewHtml}`;

    droppedEl.parentNode.replaceChild(wrapper, droppedEl);

    wrapper.addEventListener('click', (e) => {
      e.stopPropagation();
      this.selectNode(uniqueId);
    });

    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
    this.selectNode(uniqueId);
  }

  addComponentToColumn(compName, targetCol = null) {
    const col = targetCol || document.querySelector('[data-shell-container]:not(.site-footer__grid), .builder-column');
    if (!col || !compName || !this.draft?.documents?.shell?.nodes) return null;

    const targetColId = col.dataset.shellContainer || col.dataset.builderCol || col.id;
    const catalogItem = this.catalog.find((c) => c.name === compName) || {};
    const defaultProps = Object.assign({}, catalogItem.default_props || {});
    const uniqueId = `w_${compName.replace(/-/g, '_')}_${Date.now()}`;

    const newNode = {
      id: uniqueId,
      type: 'component',
      name: compName,
      props: defaultProps,
    };

    const nodes = this.draft.documents.shell.nodes;
    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || [];
          item.children.push(newNode);
          return true;
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) {
          return true;
        }
      }
      return false;
    };

    if (targetColId) {
      insertIntoCol(nodes, targetColId);
    } else {
      nodes.push(newNode);
    }

    const previewHtml = this.renderWidgetPreviewHtml(newNode);
    const wrapper = document.createElement('div');
    wrapper.className = 'builder-widget-wrapper designer-selected';
    wrapper.dataset.shellWidget = uniqueId;
    wrapper.dataset.widgetId = uniqueId;
    wrapper.dataset.component = compName;
    wrapper.innerHTML = `<span class="builder-drag-handle"><i class="fa-solid fa-grip-vertical"></i></span>${previewHtml}`;

    col.appendChild(wrapper);

    wrapper.addEventListener('click', (e) => {
      e.stopPropagation();
      this.selectNode(uniqueId);
    });

    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
    this.selectNode(uniqueId);
    return wrapper;
  }

  handleCanvasHeaderItemMove(evt) {
    const headerInner = document.querySelector('.site-header__inner');
    if (!headerInner || !this.draft?.documents?.shell?.nodes) return;

    const findHeaderNode = (list) => {
      for (const item of list) {
        if (item.id === 'shell-header' || item.role === 'header') {
          return item;
        }
        if (Array.isArray(item.children)) {
          const found = findHeaderNode(item.children);
          if (found) return found;
        }
      }
      return null;
    };

    const headerNode = findHeaderNode(this.draft.documents.shell.nodes);
    if (!headerNode || !Array.isArray(headerNode.children)) return;

    const currentOrder = [];
    headerInner.childNodes.forEach((child) => {
      if (child.nodeType !== 1) return;
      if (child.classList.contains('site-header__brand')) currentOrder.push('hdr-brand');
      if (child.classList.contains('site-header__search')) currentOrder.push('hdr-search');
      if (child.classList.contains('site-header__nav') || child.classList.contains('navbar')) currentOrder.push('hdr-nav');
      if (child.classList.contains('site-header__utilities')) currentOrder.push('hdr-user');
    });

    if (currentOrder.length > 0) {
      const sortedChildren = [];
      for (const id of currentOrder) {
        const found = headerNode.children.find((c) => c.id === id || c.name === id);
        if (found) sortedChildren.push(found);
      }
      for (const child of headerNode.children) {
        if (!sortedChildren.includes(child)) sortedChildren.push(child);
      }
      headerNode.children = sortedChildren;
    }

    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCanvasFooterInnerMove(evt) {
    const footerNode = this.draft?.documents?.shell?.nodes?.find((n) => n.role === 'footer' || n.id === 'shell-footer');
    if (footerNode) {
      footerNode.props = footerNode.props || {};
      footerNode.props.inner_updated = Date.now();
    }
    this.recordHistory();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  reorderNodesBySectionKeys(keys) {
    if (!this.draft?.documents?.shell?.nodes) return;
    const nodes = this.draft.documents.shell.nodes;
    const keyMap = {
      'shell-header': ['shell-header', 'header'],
      'shell-main': ['shell-body-wrapper', 'shell-main-container', 'main', 'body_wrapper'],
      'shell-stats': ['shell-stats', 'stats'],
      'shell-footer': ['shell-footer', 'footer'],
    };
    const sorted = [];
    for (const key of keys) {
      const candidates = keyMap[key] || [key];
      const idx = nodes.findIndex((n) => candidates.includes(n.id) || candidates.includes(n.role));
      if (idx !== -1) {
        sorted.push(nodes.splice(idx, 1)[0]);
      }
    }
    this.draft.documents.shell.nodes = [...sorted, ...nodes];
  }

  handleCanvasFooterColMove(evt) {
    const footerGrid = document.querySelector('.site-footer__grid');
    if (!footerGrid || !this.draft?.documents?.shell?.nodes) return;
    const cols = Array.from(footerGrid.querySelectorAll('.site-footer__col')).map((el) => el.dataset.shellCol || '');
    const footerNode = this.draft.documents.shell.nodes.find((n) => n.role === 'footer' || n.id === 'shell-footer');
    if (footerNode) {
      footerNode.props = footerNode.props || {};
      footerNode.props.columns_order = cols;
    }
    this.recordHistory();
    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleNodeMove(moveData) {
    const { nodeId, targetParentId, newIndex } = moveData;
    if (!this.draft?.documents?.shell?.nodes) return;
    const nodes = this.draft.documents.shell.nodes;

    const removeNode = (list, id) => {
      for (let i = 0; i < list.length; i++) {
        if (list[i].id === id) {
          return list.splice(i, 1)[0];
        }
        if (Array.isArray(list[i].children)) {
          const found = removeNode(list[i].children, id);
          if (found) return found;
        }
      }
      return null;
    };

    const movedNode = removeNode(nodes, nodeId);
    if (!movedNode) return;

    if (!targetParentId || targetParentId === 'root') {
      nodes.splice(newIndex, 0, movedNode);
    } else {
      const insertNode = (list, parentId) => {
        for (const item of list) {
          if (item.id === parentId) {
            item.children = item.children || [];
            item.children.splice(newIndex, 0, movedNode);
            return true;
          }
          if (Array.isArray(item.children) && insertNode(item.children, parentId)) {
            return true;
          }
        }
        return false;
      };
      if (!insertNode(nodes, targetParentId)) {
        nodes.splice(newIndex, 0, movedNode);
      }
    }

    this.syncCanvasFromDraft();
    this.recordHistory();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  syncCanvasFromDraft() {
    if (!this.draft?.documents?.shell?.nodes) return;
    const container = document.querySelector('.layout-sidebar__content') || document.body;
    const sectionKeyMap = {
      'shell-header': 'shell-header',
      'shell-body-wrapper': 'shell-main',
      'shell-main-container': 'shell-main',
      'shell-stats': 'shell-stats',
      'shell-footer': 'shell-footer',
    };
    for (const node of this.draft.documents.shell.nodes) {
      const sectionKey = sectionKeyMap[node.id] || sectionKeyMap[node.role] || node.id;
      const el = container.querySelector(`[data-shell-section="${sectionKey}"]`);
      if (el && el.parentNode === container) {
        container.appendChild(el);
      }
    }

    const syncWidgetHierarchy = (node) => {
      if (node.role === 'column' || node.type === 'container') {
        const colEl = document.querySelector(`[data-shell-container="${node.id}"], [data-builder-col="${node.id}"]`);
        if (colEl && Array.isArray(node.children)) {
          for (const child of node.children) {
            const wEl = document.querySelector(`[data-shell-widget="${child.id}"], [data-widget-id="${child.id}"]`);
            if (wEl) {
              colEl.appendChild(wEl);
            }
          }
        }
      }
      if (Array.isArray(node.children)) {
        for (const child of node.children) {
          syncWidgetHierarchy(child);
        }
      }
    };
    for (const rootNode of this.draft.documents.shell.nodes) {
      syncWidgetHierarchy(rootNode);
    }
  }

  selectNode(nodeId) {
    this.selectedNodeId = nodeId;

    document.querySelectorAll('.builder-widget-wrapper.designer-selected').forEach((el) => {
      el.classList.remove('designer-selected');
    });
    document.querySelectorAll('.designer-tree-node.selected').forEach((el) => {
      el.classList.remove('selected');
    });

    const canvasWidget = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"]`);
    if (canvasWidget) {
      canvasWidget.classList.add('designer-selected');
    }

    const treeNode = this.panel.querySelector(`.designer-tree-node[data-node-id="${nodeId}"]`);
    if (treeNode) {
      treeNode.classList.add('selected');
    }

    const node = this.findNodeById(this.draft?.documents?.shell?.nodes || [], nodeId);
    this.renderPropertyEditor(node);
    this.switchTab('properties');
  }

  clearSelection() {
    this.selectedNodeId = null;
    document.querySelectorAll('.builder-widget-wrapper.designer-selected').forEach((el) => {
      el.classList.remove('designer-selected');
    });
    document.querySelectorAll('.designer-tree-node.selected').forEach((el) => {
      el.classList.remove('selected');
    });
    this.renderPropertyEditor(null);
  }

  findNodeById(list, id) {
    for (const item of list) {
      if (item.id === id) return item;
      if (Array.isArray(item.children)) {
        const found = this.findNodeById(item.children, id);
        if (found) return found;
      }
    }
    return null;
  }

  renderPropertyEditor(node) {
    const container = this.panel.querySelector('#designer-properties-container');
    if (!container) return;

    if (!node) {
      container.innerHTML = `
        <div class="status-card status-card--neutral status-card--compact">
          <div class="status-card__icon"><i class="fa-solid fa-arrow-pointer"></i></div>
          <div class="status-card__content"><p class="status-card__message">${window.ForumDesignerI18n?.no_component_selected || 'Bileşen seçiniz.'}</p></div>
        </div>
      `;
      return;
    }

    const catalogItem = this.catalog.find((c) => c.name === node.name) || {};
    const editableProps = catalogItem.editable_props || this.getFallbackEditableProps(node.name);
    const { icon, label } = this.getNodeDisplayInfo(node);
    const editingTitle = (window.ForumDesignerI18n?.editing_props_for || ':name Özellikleri').replace(':name', label);

    let fieldsHtml = '';
    const propKeys = Object.keys(editableProps);

    if (propKeys.length === 0) {
      fieldsHtml = `<p class="text-xs text-text-muted p-2">${window.ForumDesignerI18n?.no_documents_to_publish || 'Düzenlenebilir özellik bulunmuyor.'}</p>`;
    } else {
      for (const propKey of propKeys) {
        const propType = editableProps[propKey];
        const propLabel = window.ForumDesignerI18n?.[`prop_${propKey}`] || propKey;
        const currentVal = node.props?.[propKey] ?? catalogItem.default_props?.[propKey] ?? '';

        fieldsHtml += `<div class="designer-prop-field">`;
        fieldsHtml += `<label class="designer-prop-label">${propLabel}</label>`;

        if (propType === 'text') {
          fieldsHtml += `<input type="text" class="designer-prop-input" data-prop-key="${propKey}" value="${this.escapeAttr(String(currentVal))}" />`;
        } else if (propType === 'textarea') {
          fieldsHtml += `<textarea class="designer-prop-input" rows="3" data-prop-key="${propKey}">${this.escapeHtml(String(currentVal))}</textarea>`;
        } else if (propType === 'wysiwyg') {
          fieldsHtml += `
            <div class="designer-mini-toolbar">
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="bold"><i class="fa-solid fa-bold"></i></button>
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="italic"><i class="fa-solid fa-italic"></i></button>
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="underline"><i class="fa-solid fa-underline"></i></button>
            </div>
            <div contenteditable="true" class="designer-prop-wysiwyg designer-input" data-prop-key="${propKey}">${String(currentVal)}</div>
          `;
        } else if (propType === 'toggle') {
          const isChecked = Boolean(currentVal && currentVal !== 'false');
          fieldsHtml += `
            <label class="designer-switch">
              <input type="checkbox" class="designer-prop-toggle" data-prop-key="${propKey}" ${isChecked ? 'checked' : ''} />
              <span class="designer-slider"></span>
            </label>
          `;
        } else if (propType.startsWith('select:')) {
          const options = propType.replace('select:', '').split(',');
          fieldsHtml += `<select class="designer-prop-input designer-prop-select" data-prop-key="${propKey}">`;
          for (const opt of options) {
            const isSelected = String(currentVal) === opt ? ' selected' : '';
            const optLabel = window.ForumDesignerI18n?.[`variant_${opt}`]
              || window.ForumDesignerI18n?.[`target_${opt}`]
              || window.ForumDesignerI18n?.[`height_${opt}`]
              || window.ForumDesignerI18n?.[`align_${opt}`]
              || window.ForumDesignerI18n?.[`style_${opt}`]
              || opt;
            fieldsHtml += `<option value="${opt}"${isSelected}>${optLabel}</option>`;
          }
          fieldsHtml += `</select>`;
        } else if (propType === 'color') {
          fieldsHtml += `<input type="color" class="designer-prop-color" data-prop-key="${propKey}" value="${currentVal || '#6366f1'}" />`;
        }
        fieldsHtml += `</div>`;
      }
    }

    container.innerHTML = `
      <div class="designer-props-card">
        <div class="designer-props-card__header">
          <div class="flex items-center gap-2">
            <i class="fa-solid ${icon} text-sm"></i>
            <span class="font-bold text-xs">${editingTitle}</span>
          </div>
          <span class="text-[10px] text-text-muted">${node.id}</span>
        </div>
        <div class="designer-props-card__body">
          ${fieldsHtml}
        </div>
        <div class="designer-props-card__footer">
          <button type="button" class="btn btn--danger btn--sm w-full" data-action="delete-node">
            <i class="fa-solid fa-trash mr-1.5"></i>
            <span>${window.ForumDesignerI18n?.delete_confirm || 'Sil'}</span>
          </button>
        </div>
      </div>
    `;

    container.querySelectorAll('input.designer-prop-input, textarea.designer-prop-input, select.designer-prop-select, input.designer-prop-color').forEach((input) => {
      input.addEventListener('input', (e) => {
        const key = e.target.dataset.propKey;
        const val = e.target.value;
        this.updateNodeProp(node.id, key, val);
      });
    });

    container.querySelectorAll('.designer-prop-toggle').forEach((toggle) => {
      toggle.addEventListener('change', (e) => {
        const key = e.target.dataset.propKey;
        const val = e.target.checked;
        this.updateNodeProp(node.id, key, val);
      });
    });

    container.querySelectorAll('.designer-prop-wysiwyg').forEach((editor) => {
      editor.addEventListener('input', (e) => {
        const key = e.target.dataset.propKey;
        const val = e.target.innerHTML;
        this.updateNodeProp(node.id, key, val);
      });
    });

    container.querySelectorAll('[data-wysiwyg-cmd]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const cmd = e.currentTarget.dataset.wysiwygCmd;
        document.execCommand(cmd, false, null);
      });
    });

    const deleteBtn = container.querySelector('[data-action="delete-node"]');
    if (deleteBtn) {
      deleteBtn.addEventListener('click', () => this.deleteNode(node.id));
    }
  }

  updateNodeProp(nodeId, propKey, value) {
    const node = this.findNodeById(this.draft?.documents?.shell?.nodes || [], nodeId);
    if (!node) return;
    node.props = node.props || {};
    node.props[propKey] = value;
    this.updateCanvasWidgetPreview(node);
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  updateCanvasWidgetPreview(node) {
    const wrapper = document.querySelector(`[data-shell-widget="${node.id}"], [data-widget-id="${node.id}"]`);
    if (!wrapper) return;
    const previewHtml = this.renderWidgetPreviewHtml(node);
    wrapper.innerHTML = `<span class="builder-drag-handle"><i class="fa-solid fa-grip-vertical"></i></span>${previewHtml}`;
  }

  async deleteNode(nodeId) {
    if (window.Swal) {
      const confirm = await window.Swal.fire({
        icon: 'warning',
        title: window.ForumDesignerI18n?.delete_confirm || 'Silmek istediğinize emin misiniz?',
        showCancelButton: true,
        confirmButtonText: window.ForumDesignerI18n?.publish_confirm_btn || 'Evet',
        cancelButtonText: window.ForumDesignerI18n?.cancel_btn || 'İptal',
      });
      if (!confirm.isConfirmed) return;
    }

    const removeRecursive = (list, id) => {
      for (let i = 0; i < list.length; i++) {
        if (list[i].id === id) {
          return list.splice(i, 1)[0];
        }
        if (Array.isArray(list[i].children)) {
          const found = removeRecursive(list[i].children, id);
          if (found) return found;
        }
      }
      return null;
    };

    removeRecursive(this.draft.documents.shell.nodes, nodeId);

    const el = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"]`);
    if (el) el.remove();

    this.selectedNodeId = null;
    this.recordHistory();
    this.renderTree();
    this.renderPropertyEditor(null);
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  renderWidgetPreviewHtml(node) {
    const name = node.name || '';
    const p = node.props || {};
    const esc = (t) => this.escapeHtml(String(t || ''));

    if (name === 'custom-card') {
      const title = esc(p.title || 'Custom Card');
      const content = esc(p.content || '');
      const badge = p.badge ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20 mb-2">${esc(p.badge)}</span>` : '';
      const img = p.image_url ? `<div class="w-full h-36 overflow-hidden rounded-t-xl mb-3"><img src="${esc(p.image_url)}" class="w-full h-full object-cover" /></div>` : '';
      const variantClass = p.variant === 'glass' ? 'bg-surface/60 backdrop-blur-md' : (p.variant === 'hoverable' ? 'bg-surface hover:bg-surface-alt' : 'bg-surface');
      return `<div class="rounded-xl border border-border p-4 mb-3 ${variantClass} shadow-sm">${img}${badge}<h4 class="font-bold text-base mb-1.5">${title}</h4><p class="text-xs text-text-muted mb-0 leading-relaxed">${content}</p></div>`;
    }

    if (name === 'custom-accordion') {
      const title = esc(p.title || 'Accordion Title');
      const content = esc(p.content || '');
      const openAttr = p.expanded && p.expanded !== 'false' ? ' open' : '';
      return `<details class="border border-border rounded-xl bg-surface p-3.5 mb-2.5 shadow-sm group"${openAttr}><summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-xs select-none"><span>${title}</span><i class="fa-solid fa-chevron-down text-[10px] text-text-muted transition-transform group-open:rotate-180"></i></summary><div class="mt-2 text-xs text-text-muted leading-relaxed pt-2 border-t border-border/50">${content}</div></details>`;
    }

    if (name === 'custom-text') {
      const content = String(p.content || '<p>Text block</p>');
      const align = p.align === 'center' ? 'text-center' : (p.align === 'right' ? 'text-right' : 'text-left');
      return `<div class="custom-text-block text-xs text-text-main leading-relaxed mb-3 ${align}">${content}</div>`;
    }

    if (name === 'custom-image') {
      const src = p.src || '';
      const alt = esc(p.alt || 'Image');
      const caption = p.caption ? `<figcaption class="text-[11px] text-text-muted text-center mt-1.5">${esc(p.caption)}</figcaption>` : '';
      if (!src) {
        return `<div class="border-2 border-dashed border-border rounded-xl p-6 text-center text-text-muted mb-3 bg-surface/50"><i class="fa-regular fa-image text-2xl mb-1 block text-primary/60"></i><span class="text-xs">${alt}</span></div>`;
      }
      return `<figure class="mb-3"><img src="${esc(src)}" alt="${alt}" class="rounded-xl w-full h-auto object-cover shadow-sm" />${caption}</figure>`;
    }

    if (name === 'custom-button') {
      const label = esc(p.label || 'Action Button');
      const icon = p.icon ? `<i class="fa-solid ${esc(p.icon)} mr-1.5 text-xs"></i>` : '';
      const variantClass = p.variant === 'secondary' ? 'btn btn--secondary' : (p.variant === 'outline' ? 'btn btn--outline' : (p.variant === 'ghost' ? 'btn btn--ghost' : 'btn btn--primary'));
      return `<div class="my-2"><button type="button" class="${variantClass} btn--sm">${icon}<span>${label}</span></button></div>`;
    }

    if (name === 'custom-link') {
      const label = esc(p.label || 'Link Title');
      const icon = esc(p.icon || 'fa-arrow-up-right-from-square');
      const desc = p.description ? `<span class="text-[11px] text-text-muted block mt-0.5">${esc(p.description)}</span>` : '';
      return `<div class="flex items-center justify-between p-3 mb-2 rounded-xl bg-surface border border-border text-xs"><div class="flex items-center gap-2.5 min-w-0"><div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center flex-shrink-0"><i class="fa-solid ${icon} text-xs"></i></div><div class="min-w-0"><span class="font-semibold block truncate">${label}</span>${desc}</div></div><i class="fa-solid fa-chevron-right text-[10px] text-text-muted ml-2"></i></div>`;
    }

    if (name === 'custom-alert') {
      const title = esc(p.title || 'Notice');
      const msg = esc(p.message || '');
      const variant = p.variant || 'info';
      const colorMap = {
        success: 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
        warning: 'bg-amber-500/10 border-amber-500/30 text-amber-300',
        danger: 'bg-rose-500/10 border-rose-500/30 text-rose-300',
        info: 'bg-blue-500/10 border-blue-500/30 text-blue-300',
      };
      const cls = colorMap[variant] || colorMap.info;
      return `<div class="p-3 mb-2.5 rounded-xl border ${cls} text-xs leading-relaxed"><strong class="block mb-0.5 font-bold">${title}</strong><span>${msg}</span></div>`;
    }

    if (name === 'custom-spacer') {
      const hMap = { sm: '16px', lg: '48px', xl: '64px', md: '32px' };
      const h = hMap[p.height] || '32px';
      return `<div style="height: ${h};" class="w-full flex items-center justify-center border border-dashed border-border/40 text-[10px] text-text-muted" aria-hidden="true">↕ ${h}</div>`;
    }

    if (name === 'custom-divider') {
      const style = p.style || 'solid';
      return `<hr class="my-4 border-t border-border" style="border-top-style: ${style};" />`;
    }

    if (name === 'custom-video') {
      const src = esc(p.src || '');
      const caption = p.caption ? `<p class="text-[11px] text-text-muted text-center mt-1">${esc(p.caption)}</p>` : '';
      if (!src) {
        return `<div class="border-2 border-dashed border-border rounded-xl p-6 text-center text-text-muted mb-3 bg-surface/50"><i class="fa-solid fa-play text-2xl mb-1 block text-primary/60"></i><span class="text-xs">Video</span></div>`;
      }
      return `<div class="mb-3"><div class="aspect-video w-full rounded-xl overflow-hidden shadow-sm bg-black flex items-center justify-center text-white text-xs"><i class="fa-solid fa-video mr-1.5"></i><span>${src}</span></div>${caption}</div>`;
    }

    const { icon, label } = this.getNodeDisplayInfo(node);
    return `<div class="p-4 rounded-xl border border-border bg-surface mb-3 flex items-center gap-3"><i class="fa-solid ${icon} text-lg text-primary"></i><div><h4 class="font-bold text-xs">${label}</h4><p class="text-[10px] text-text-muted mb-0">${node.id}</p></div></div>`;
  }

  getFallbackEditableProps(componentName) {
    const defaults = {
      'custom-card': { title: 'text', content: 'textarea', image_url: 'text', badge: 'text', variant: 'select:default,hoverable,glass', link_url: 'text' },
      'custom-accordion': { title: 'text', content: 'textarea', expanded: 'toggle', variant: 'select:default,bordered,flush' },
      'custom-text': { content: 'wysiwyg', align: 'select:left,center,right' },
      'custom-image': { src: 'text', alt: 'text', caption: 'text', width: 'select:full,3/4,1/2,1/3', link_url: 'text' },
      'custom-button': { label: 'text', url: 'text', variant: 'select:primary,secondary,outline,ghost', icon: 'text', target: 'select:self,blank' },
      'custom-link': { label: 'text', url: 'text', icon: 'text', description: 'text' },
      'custom-alert': { title: 'text', message: 'textarea', variant: 'select:info,success,warning,danger' },
      'custom-spacer': { height: 'select:sm,md,lg,xl' },
      'custom-divider': { style: 'select:solid,dashed,dotted', color: 'text' },
      'custom-video': { src: 'text', poster: 'text', caption: 'text', autoplay: 'toggle' },
    };
    return defaults[componentName] || { title: 'text' };
  }

  escapeHtml(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  escapeAttr(str) {
    return String(str).replace(/"/g, '&quot;');
  }

  validateDrop(componentName, targetRole) {
    return true;
  }

  recordHistory() {
    if (!this.draft) return;
    this.undoStack.push(JSON.parse(JSON.stringify(this.draft)));
    if (this.undoStack.length > this.maxHistory) {
      this.undoStack.shift();
    }
    this.redoStack = [];
    this.updateUndoRedoButtons();
  }

  undo() {
    if (this.undoStack.length === 0) return;
    this.redoStack.push(JSON.parse(JSON.stringify(this.draft)));
    this.draft = this.undoStack.pop();
    this.renderTree();
    this.syncCanvasFromDraft();
    this.updateUndoRedoButtons();
    this.triggerAutoSave();
  }

  redo() {
    if (this.redoStack.length === 0) return;
    this.undoStack.push(JSON.parse(JSON.stringify(this.draft)));
    this.draft = this.redoStack.pop();
    this.renderTree();
    this.syncCanvasFromDraft();
    this.updateUndoRedoButtons();
    this.triggerAutoSave();
  }

  updateUndoRedoButtons() {
    const undoBtn = this.panel.querySelector('#btn-designer-undo');
    const redoBtn = this.panel.querySelector('#btn-designer-redo');
    if (undoBtn) undoBtn.disabled = this.undoStack.length === 0;
    if (redoBtn) redoBtn.disabled = this.redoStack.length === 0;
  }

  triggerAutoSave() {
    this.setSaveStatus('saving', window.ForumDesignerI18n?.status_saving || '');
    clearTimeout(this.saveTimeout);
    this.saveTimeout = setTimeout(() => this.saveDraft(), 800);
  }

  async saveDraft() {
    if (!this.draft || this.isSaving) return;
    this.isSaving = true;

    try {
      const url = this.draftUrl();
      if (!url) return;
      const response = await fetch(url, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-Expected-Version': String(this.draft.draft_version || 1),
        },
        body: JSON.stringify(this.draft),
      });

      if (response.status === 409) {
        this.setSaveStatus('conflict', window.ForumDesignerI18n?.status_conflict || '');
        if (window.Swal) {
          window.Swal.fire({
            icon: 'warning',
            title: window.ForumDesignerI18n?.conflict_title || '',
            text: window.ForumDesignerI18n?.conflict_text || '',
          });
        }
        return;
      }

      const res = await response.json();
      if (res.data) {
        this.draft.draft_version = res.data.draft_version;
      }
      this.hasChanges = false;
      this.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '');
    } catch (e) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    } finally {
      this.isSaving = false;
    }
  }

  async publish() {
    if (!this.canPublish || !this.draft) return;

    if (window.Swal) {
      const confirm = await window.Swal.fire({
        icon: 'question',
        title: window.ForumDesignerI18n?.publish_confirm_title || '',
        text: window.ForumDesignerI18n?.publish_confirm_text || '',
        showCancelButton: true,
        confirmButtonText: window.ForumDesignerI18n?.publish_confirm_btn || '',
        cancelButtonText: window.ForumDesignerI18n?.cancel_btn || '',
      });
      if (!confirm.isConfirmed) return;
    }

    try {
      this.setSaveStatus('publishing', window.ForumDesignerI18n?.status_publishing || '');
      const url = this.draftUrl('publish');
      if (!url) return;
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ note: window.ForumDesignerI18n?.publish_note || '' }),
      }).then((r) => r.json());

      if (res.error) {
        throw new Error(res.message || (window.ForumDesignerI18n?.publish_failed || ''));
      }

      if (window.Swal) {
        await window.Swal.fire({
          icon: 'success',
          title: window.ForumDesignerI18n?.publish_success_title || '',
          text: window.ForumDesignerI18n?.publish_success_text || '',
          timer: 1500,
          showConfirmButton: false,
        });
      }
      window.location.reload();
    } catch (err) {
      if (window.Swal) {
        window.Swal.fire({ icon: 'error', title: window.ForumDesignerI18n?.publish_error_title || '', text: err.message });
      }
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_publish_error || '');
    }
  }

  async preview() {
    if (!this.draft) return;
    try {
      if (this.hasChanges) {
        await this.saveDraft();
      }
      const url = this.draftUrl('preview');
      if (!url) return;
      const res = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json' },
      }).then((r) => r.json());

      if (res.preview_url) {
        const win = window.open(res.preview_url, '_blank');
        if (!win || win.closed || typeof win.closed === 'undefined') {
          window.location.href = res.preview_url;
        }
      }
    } catch (e) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    }
  }

  setSaveStatus(status, text) {
    const badge = this.panel.querySelector('#designer-save-status');
    if (!badge) return;
    badge.dataset.status = status;
    const iconMap = {
      saved: 'fa-circle-check',
      saving: 'fa-spinner fa-spin',
      publishing: 'fa-cloud-arrow-up',
      error: 'fa-triangle-exclamation',
      conflict: 'fa-triangle-exclamation',
      loading: 'fa-circle-notch fa-spin',
    };
    const icon = iconMap[status] || 'fa-circle-info';
    badge.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${text}</span>`;
  }

  hasUnsavedChanges() {
    return this.hasChanges;
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new LiveDesignerApp());
  } else {
    new LiveDesignerApp();
  }
}
