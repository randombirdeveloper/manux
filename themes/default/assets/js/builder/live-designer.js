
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

    this.init();
  }

  draftUrl(action = '') {
    const base = this.draftsEndpoint ? `${this.draftsEndpoint}/${encodeURIComponent(String(this.draft?.id || 0))}` : '';
    return action ? `${base}/${action}` : base;
  }

  init() {
    this.bindEvents();
    window.liveDesignerApp = this;
  }

  bindEvents() {
    this.toggleBtn.addEventListener('click', () => this.toggle());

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

    const themePanel = document.querySelector('#theme-customizer-panel');
    if (themePanel && !themePanel.classList.contains('hidden')) {
      const themeClose = themePanel.querySelector('[data-theme-customizer-close]');
      if (themeClose) themeClose.click();
    }

    if (!this.draft) {
      await this.loadInitialData();
    }
    await this.initCanvasSortables();
  }

  close() {
    this.isOpen = false;
    this.destroyCanvasSortables();
    this.panel.classList.add('hidden');
    this.toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('live-designer-open');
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

      this.catalog = catRes.data || [];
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
      console.error('[LiveDesigner] Failed to load data:', err);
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

      html += `
        <li class="designer-tree-item" data-node-id="${node.id}" data-type="${node.type}">
          <div class="designer-tree-node" data-node-id="${node.id}">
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

    list.innerHTML = this.catalog.map((c) => `
      <div class="designer-catalog-item" data-component-name="${c.name}">
        <i class="fa-solid ${c.icon || 'fa-cube'} text-brand-400 text-base"></i>
        <span class="font-semibold">${c.name}</span>
      </div>
    `).join('');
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
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable], .live-designer-panel, .theme-customizer-panel, .spotlight-backdrop, .notification-drawer, script, style, link, meta',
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
        handle: null,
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
        draggable: '.builder-widget-wrapper, [data-shell-widget]',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => this.handleCanvasWidgetMove(evt),
      });
      if (widgetSortable) {
        this.canvasSortables.push(widgetSortable);
      }
    }

    const footerGrid = document.querySelector('.site-footer__grid');
    if (footerGrid) {
      const footerSortable = await this.sortableAdapter.makeSortable(footerGrid, 'canvas-footer-cols', {
        draggable: '.site-footer__col',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => this.handleCanvasFooterColMove(evt),
      });
      if (footerSortable) {
        this.canvasSortables.push(footerSortable);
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
    this.updateUndoRedoButtons();
    this.triggerAutoSave();
  }

  redo() {
    if (this.redoStack.length === 0) return;
    this.undoStack.push(JSON.parse(JSON.stringify(this.draft)));
    this.draft = this.redoStack.pop();
    this.renderTree();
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
