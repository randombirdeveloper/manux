import { SortableAdapter } from './sortable-adapter.js';
import {
  CommandManager,
  isDescendant,
  findNodeById,
  findParentAndIndex,
  findNodeInDocuments,
  AddNodeCommand,
  RemoveNodeCommand,
  MoveNodeCommand,
  DuplicateNodeCommand,
  UpdatePropsCommand,
  ToggleVisibilityCommand,
  ReorderItemsCommand
} from './command-manager.js';

export class LiveDesignerApp {
  constructor() {
    this.panel = document.querySelector('#live-designer-panel');
    this.toggleBtn = document.querySelector('#live-designer-toggle');
    if (!this.panel || !this.toggleBtn) return;
    if (this.panel.dataset.designerBound === 'true' && window.liveDesignerApp) {
      return window.liveDesignerApp;
    }
    this.panel.dataset.designerBound = 'true';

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
    this.commandManager = new CommandManager({ maxHistory: 100 });
    this.maxHistory = 100;
    this.hasChanges = false;
    this.isSaving = false;
    this.saveTimeout = null;
    this.canvasSortables = [];
    this.selectedNodeId = null;
    this.selectedScope = 'shell';

    this.sortableAdapter = new SortableAdapter({
      onMove: (moveData) => this.handleNodeMove(moveData),
      canDrop: (componentName, targetRole) => this.validateDrop(componentName, targetRole),
    });

    this.catalogEndpoint = this.panel?.dataset?.catalogUrl || window.__appConfig?.api?.designCatalog || '';
    this.draftsEndpoint = this.panel?.dataset?.draftsUrl || window.__appConfig?.api?.designDrafts || '';
    this.categoriesEndpoint = this.panel?.dataset?.categoriesUrl || window.__appConfig?.api?.categories || '';
    this.translationsEndpoint = this.panel?.dataset?.translationsUrl || '/api/v1/translations/overrides';
    this.previewFragmentEndpoint = this.panel?.dataset?.previewFragmentUrl || '/api/v1/forum-design/preview-fragment';
    this.csrfToken = this.panel?.dataset?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';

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

  getHeaders(extra = {}) {
    const headers = Object.assign({ 'Content-Type': 'application/json', Accept: 'application/json' }, extra);
    if (this.csrfToken) {
      headers['X-CSRF-Token'] = this.csrfToken;
    }
    return headers;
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

    const treeAddBtn = this.panel.querySelector('#btn-tree-add-component');
    if (treeAddBtn) {
      treeAddBtn.addEventListener('click', () => {
        this.switchTab('catalog');
        const input = this.panel.querySelector('#designer-catalog-search');
        if (input) input.focus();
      });
    }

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
      if (e.target.closest('#live-designer-panel') || e.target.closest('.live-preview-banner') || e.target.closest('.swal2-container')) {
        const breadcrumbItem = e.target.closest('[data-breadcrumb-node-id]');
        if (breadcrumbItem) {
          const targetId = breadcrumbItem.dataset.breadcrumbNodeId;
          if (targetId) this.selectNode(targetId);
        }
        return;
      }

      const link = e.target.closest('a');
      if (link) {
        e.preventDefault();
      }

      const toolbarBtn = e.target.closest('.builder-toolbar-btn');
      if (toolbarBtn) {
        e.stopPropagation();
        e.preventDefault();
        const action = toolbarBtn.dataset.action;
        const toolbar = toolbarBtn.closest('.builder-element-toolbar');
        const nodeId = toolbar?.dataset?.toolbarNodeId;
        if (nodeId) {
          if (action === 'toggle-visibility') {
            this.toggleNodeVisibility(nodeId);
          } else if (action === 'delete-node') {
            this.confirmAndDeleteNode(nodeId);
          }
        }
        return;
      }

      const selectableEl = e.target.closest('.builder-widget-wrapper, [data-shell-widget], [data-node-id], [data-builder-section], [data-builder-col]');
      if (selectableEl) {
        const widgetId = selectableEl.dataset.shellWidget || selectableEl.dataset.widgetId || selectableEl.dataset.nodeId || selectableEl.dataset.builderSection || selectableEl.dataset.builderCol || selectableEl.id;
        const scope = selectableEl.dataset.scope || null;
        if (widgetId) {
          this.selectNode(widgetId, scope);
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
    if (!document.querySelector('link[data-live-designer-style]')) {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.setAttribute('data-live-designer-style', 'true');
      link.href = this.panel?.dataset?.styleUrl || '/themes/default/assets/css/live-designer.css';
      document.head.appendChild(link);
    }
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
    this.initI18nOverlays();
  }

  close() {
    this.isOpen = false;
    this.destroyCanvasSortables();
    this.removeCanvasDragHandles();
    this.removeI18nOverlays();
    this.clearSelection();
    this.panel.classList.add('hidden');
    this.toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('live-designer-open');
    document.body.classList.remove('designer-dock-right');
    document.body.style.paddingLeft = '';
    document.body.style.paddingRight = '';
    document.body.style.paddingBottom = '';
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

    if (this.selectedNodeId && this.draft?.documents?.shell?.nodes) {
      const node = this.findNodeById(this.draft.documents.shell.nodes, this.selectedNodeId);
      if (node) this.renderPropertyEditor(node);
    }
    this.syncCanvasFromDraft();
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
        fetch(catalogEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null),
        fetch(draftsEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null),
      ]);

      const catPayload = catRes?.data || catRes || {};
      this.catalog = Array.isArray(catPayload) ? catPayload : (Array.isArray(catPayload.catalog) ? catPayload.catalog : []);
      this.rawCategories = Array.isArray(catPayload.categories) ? catPayload.categories : [];

      if (draftRes && draftRes.data) {
        this.draft = draftRes.data;
      } else {
        const createRes = await fetch(draftsEndpoint, {
          method: 'POST',
          headers: this.getHeaders(),
          body: JSON.stringify({ tenant_id: this.tenantId, theme: this.theme }),
        }).then((r) => r.json()).catch(() => null);
        this.draft = createRes?.data || { draft_version: 1, documents: { shell: { nodes: [] } } };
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

    container.querySelectorAll('[data-toggle-tree]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = btn.dataset.toggleTree;
        const children = container.querySelector(`[data-tree-children="${nodeId}"]`);
        if (children) {
          const isCollapsed = children.classList.toggle('hidden');
          const icon = btn.querySelector('i');
          if (icon) {
            icon.classList.toggle('fa-chevron-right', isCollapsed);
            icon.classList.toggle('fa-chevron-down', !isCollapsed);
          }
        }
      });
    });

    container.querySelectorAll('[data-toggle-visibility]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = btn.dataset.toggleVisibility;
        if (nodeId) {
          this.toggleNodeVisibility(nodeId);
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
    const isHidden = node.props?.visible === false || node.props?.is_hidden === true || node.is_hidden === true;

    const friendlyMap = {
      topbar: window.ForumDesignerI18n?.node_topbar || 'Üst Çubuk',
      'shell-topbar': window.ForumDesignerI18n?.node_topbar || 'Üst Çubuk',
      body_wrapper: window.ForumDesignerI18n?.node_body_wrapper || 'Sayfa Gövdesi',
      'shell-body-wrapper': window.ForumDesignerI18n?.node_body_wrapper || 'Sayfa Gövdesi',
      'body-wrapper': window.ForumDesignerI18n?.node_body_wrapper || 'Sayfa Gövdesi',
      'header-nav': window.ForumDesignerI18n?.node_header_nav || 'Header Menüsü',
      'hdr-nav': window.ForumDesignerI18n?.node_header_nav || 'Header Menüsü',
      'sidebar-menu': window.ForumDesignerI18n?.node_sidebar_menu || 'Sidebar Menüsü',
      sidebar_menu: window.ForumDesignerI18n?.node_sidebar_menu || 'Sidebar Menüsü',
      'footer-columns': window.ForumDesignerI18n?.node_footer_columns || 'Footer Kolonları',
      'shell-footer': window.ForumDesignerI18n?.node_shell_footer || 'Alt Bilgi (Footer)',
      'shell-header': window.ForumDesignerI18n?.node_shell_header || 'Üst Başlık (Header)',
      header: window.ForumDesignerI18n?.node_shell_header || 'Üst Başlık (Header)',
      footer: window.ForumDesignerI18n?.node_shell_footer || 'Alt Bilgi (Footer)',
      main_content: window.ForumDesignerI18n?.node_main_content || 'Ana İçerik',
      'main-content': window.ForumDesignerI18n?.node_main_content || 'Ana İçerik',
      'header-brand': window.ForumDesignerI18n?.node_header_brand || 'Site Logosu/Adı',
      'hdr-brand': window.ForumDesignerI18n?.node_header_brand || 'Site Logosu/Adı',
      'quick-search': window.ForumDesignerI18n?.node_quick_search || 'Hızlı Arama',
      'hdr-search': window.ForumDesignerI18n?.node_quick_search || 'Hızlı Arama',
      'header-user-menu': window.ForumDesignerI18n?.node_header_user_menu || 'Kullanıcı Menüsü',
      'hdr-user-menu': window.ForumDesignerI18n?.node_header_user_menu || 'Kullanıcı Menüsü',
    };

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
      'custom-countdown': 'fa-stopwatch text-orange-400',
      countdown: 'fa-stopwatch text-orange-400',
      'custom-progress': 'fa-bars-progress text-emerald-400',
      progress: 'fa-bars-progress text-emerald-400',
      'custom-tabs': 'fa-folder-open text-blue-400',
      tabs: 'fa-folder-open text-blue-400',
      'custom-quote': 'fa-quote-left text-amber-400',
      quote: 'fa-quote-left text-amber-400',
      'custom-embed': 'fa-code text-cyan-400',
      embed: 'fa-code text-cyan-400',
      'custom-stats-grid': 'fa-chart-simple text-purple-400',
      'stats-grid': 'fa-chart-simple text-purple-400',
      'custom-cta': 'fa-bullhorn text-pink-400',
      cta: 'fa-bullhorn text-pink-400',
      'custom-testimonial': 'fa-comment-dots text-teal-400',
      testimonial: 'fa-comment-dots text-teal-400',
      'reply-editor': 'fa-pen-to-square text-indigo-400',
      'thread-list': 'fa-list-ul text-blue-400',
      'post-list': 'fa-message text-sky-400',
      'search-box': 'fa-magnifying-glass text-violet-400',
      'category-header': 'fa-heading text-emerald-400',
      section: 'fa-layer-group text-brand-400',
      column: 'fa-columns text-sky-400',
      row: 'fa-grip-lines text-slate-400',
      header: 'fa-window-maximize text-blue-400',
      footer: 'fa-window-minimize text-slate-400',
      main: 'fa-table-cells-large text-indigo-400',
    };

    const icon = iconMap[name] || iconMap[role] || (isContainer ? 'fa-folder text-brand-500' : 'fa-cube text-brand-500');
    const keyName = name ? name.replace(/-/g, '_') : '';
    const label = friendlyMap[id]
      || friendlyMap[role]
      || friendlyMap[name]
      || window.ForumDesignerI18n?.[`widget_${keyName}`]
      || window.ForumDesignerI18n?.[id]
      || window.ForumDesignerI18n?.[role]
      || name || role || id;

    return { icon, label, isHidden };
  }

  buildTreeHtml(nodes, depth = 0) {
    let html = `<ul class="designer-tree-branch space-y-1"${depth > 0 ? ' style="padding-left: 14px;"' : ''}>`;
    for (const node of nodes) {
      const isContainer = node.type === 'container';
      const hasChildren = isContainer && Array.isArray(node.children) && node.children.length > 0;
      const { icon, label, isHidden } = this.getNodeDisplayInfo(node);
      const isSelected = node.id === this.selectedNodeId ? ' selected' : '';
      const hiddenClass = isHidden ? ' designer-tree-node--hidden opacity-60' : '';
      const childCount = hasChildren ? node.children.length : 0;

      html += `
        <li class="designer-tree-item" data-node-id="${node.id}" data-type="${node.type}">
          <div class="designer-tree-node${isSelected}${hiddenClass} flex items-center justify-between" data-node-id="${node.id}">
            <div class="flex items-center gap-1.5 min-w-0 flex-1">
              ${hasChildren ? `
                <button type="button" class="designer-tree-chevron p-0.5 text-muted hover:text-text-main" data-toggle-tree="${node.id}" title="${window.ForumDesignerI18n?.tree_expand || 'Aç/Kapat'}">
                  <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </button>
              ` : '<span class="w-3"></span>'}
              <span class="designer-drag-handle"><i class="fa-solid fa-grip-vertical text-xs"></i></span>
              <i class="fa-solid ${icon} text-xs flex-shrink-0"></i>
              <span class="font-medium text-xs truncate max-w-[160px]" title="${label}">${label}</span>
            </div>
            <div class="flex items-center gap-1 ml-auto flex-shrink-0">
              ${childCount > 0 ? `<span class="designer-tree-badge text-[10px] px-1.5 py-0.5 rounded-full bg-surface-2 text-muted">${childCount}</span>` : ''}
              <button type="button" class="designer-tree-vis-btn p-1 text-muted hover:text-primary ${isHidden ? 'opacity-100 text-amber-500' : 'opacity-40 hover:opacity-100'}" data-toggle-visibility="${node.id}" title="${isHidden ? (window.ForumDesignerI18n?.tree_show_item || 'Göster') : (window.ForumDesignerI18n?.tree_hide_item || 'Gizle')}">
                <i class="fa-solid ${isHidden ? 'fa-eye-slash' : 'fa-eye'} text-[10px]"></i>
              </button>
            </div>
          </div>
          ${hasChildren ? `<div class="designer-tree-children" data-tree-children="${node.id}">${this.buildTreeHtml(node.children, depth + 1)}</div>` : ''}
        </li>
      `;
    }
    html += '</ul>';
    return html;
  }

  renderCatalog() {
    const list = this.panel.querySelector('#designer-catalog-list');
    if (!list) return;

    if (!Array.isArray(this.catalog) || this.catalog.length === 0) {
      list.innerHTML = `<p class="text-xs text-muted col-span-2">${window.ForumDesignerI18n?.empty_catalog || 'Katalog boş.'}</p>`;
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
    if (!query) {
      items.forEach((item) => {
        item.style.display = '';
      });
      return;
    }

    items.forEach((item) => {
      const text = item.querySelector(':scope > .designer-tree-node')?.textContent.toLowerCase() || '';
      if (text.includes(query)) {
        item.style.display = '';
        let parentItem = item.parentElement?.closest('.designer-tree-item');
        while (parentItem) {
          parentItem.style.display = '';
          const childrenCont = parentItem.querySelector(':scope > .designer-tree-children');
          if (childrenCont) {
            childrenCont.classList.remove('hidden');
            const icon = parentItem.querySelector(':scope > .designer-tree-node .designer-tree-chevron i');
            if (icon) {
              icon.classList.remove('fa-chevron-right');
              icon.classList.add('fa-chevron-down');
            }
          }
          parentItem = parentItem.parentElement?.closest('.designer-tree-item');
        }
      } else {
        item.style.display = 'none';
      }
    });

    items.forEach((item) => {
      if (item.querySelector('.designer-tree-item:not([style*="display: none"])')) {
        item.style.display = '';
      }
    });
  }

  async renderCategories() {
    const container = this.panel.querySelector('#designer-category-tree');
    if (!container) return;

    try {
      const categoriesEndpoint = this.categoriesEndpoint;
      if (!categoriesEndpoint) return;
      const res = await fetch(categoriesEndpoint, { headers: { Accept: 'application/json' } }).then((r) => r.json());
      const rawCategories = Array.isArray(res.data) ? res.data : [];

      const uniqueMap = new Map();
      for (const c of rawCategories) {
        if (c && c.id && !uniqueMap.has(Number(c.id))) {
          uniqueMap.set(Number(c.id), c);
        }
      }
      const uniqueById = Array.from(uniqueMap.values());
      const seenNames = new Set();
      const categories = [];
      for (const c of uniqueById) {
        const key = `${c.parent_id || 0}_${(c.name || '').trim().toLowerCase()}`;
        if (!seenNames.has(key)) {
          seenNames.add(key);
          categories.push(c);
        }
      }

      if (categories.length === 0) {
        container.innerHTML = `<p class="text-xs text-muted">${window.ForumDesignerI18n?.categories_load_error || 'Kategori bulunamadı.'}</p>`;
        return;
      }

      const dragLabel = window.ForumDesignerI18n?.drag_category || 'Kategoriyi Taşı';
      const renderedCategoryIds = new Set();

      const renderTreeBranch = (parentId = null) => {
        const branch = categories.filter((c) => {
          if (renderedCategoryIds.has(Number(c.id))) {
            return false;
          }
          if (parentId === null) {
            const hasValidParent = c.parent_id && Number(c.parent_id) > 0 && categories.some((p) => Number(p.id) === Number(c.parent_id));
            return !hasValidParent;
          }
          return Number(c.parent_id) === Number(parentId);
        }).sort((a, b) => (Number(a.order_position || 0) - Number(b.order_position || 0)));

        if (branch.length === 0 && parentId !== null) {
          return `<ul class="designer-cat-tree designer-cat-sublist" data-parent-id="${parentId}"></ul>`;
        }

        return `
          <ul class="designer-cat-tree ${parentId === null ? 'designer-category-root' : 'designer-cat-sublist'}" data-parent-id="${parentId || ''}">
            ${branch.map((cat) => {
              renderedCategoryIds.add(Number(cat.id));
              const hasSubs = categories.some((sub) => Number(sub.parent_id) === Number(cat.id));
              return `
                <li class="designer-cat-item" data-category-id="${cat.id}">
                  <div class="designer-cat-node">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                      <span class="category-drag-handle category-drag-left" title="${dragLabel}"><i class="fa-solid fa-grip-vertical"></i></span>
                      <i class="fa-solid ${hasSubs ? 'fa-folder-tree' : 'fa-folder'} text-amber-500 text-xs flex-shrink-0"></i>
                      <span class="category-name-label font-medium truncate" data-category-id="${cat.id}" title="${cat.name}">${cat.name}</span>
                    </div>
                    <span class="category-drag-handle category-drag-right" title="${dragLabel}"><i class="fa-solid fa-grip-vertical"></i></span>
                  </div>
                  ${renderTreeBranch(cat.id)}
                </li>
              `;
            }).join('')}
          </ul>
        `;
      };

      container.innerHTML = renderTreeBranch(null);

      container.querySelectorAll('.category-name-label').forEach((labelEl) => {
        labelEl.addEventListener('click', (e) => {
          e.stopPropagation();
          this.enableCategoryInlineEdit(labelEl);
        });
      });

      const lists = container.querySelectorAll('.designer-cat-tree');
      for (const ul of lists) {
        this.sortableAdapter.makeSortable(ul, 'designer-categories', {
          group: {
            name: 'designer-categories',
            pull: true,
            put: true,
          },
          draggable: '.designer-cat-item',
          handle: '.category-drag-handle',
          ghostClass: 'designer-canvas-ghost',
          chosenClass: 'designer-canvas-chosen',
          filter: 'input',
          preventOnFilter: false,
          onEnd: (evt) => this.handleCategoryMove(evt),
        });
      }
    } catch (e) {
      container.innerHTML = `<p class="text-xs text-muted">${window.ForumDesignerI18n?.categories_load_error || 'Kategoriler yüklenemedi.'}</p>`;
    }
  }

  enableCategoryInlineEdit(labelEl) {
    const catId = labelEl.dataset.categoryId;
    const currentName = labelEl.textContent.trim();
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'category-rename-input';
    input.value = currentName;
    labelEl.replaceWith(input);
    input.focus();
    input.select();

    let finished = false;
    const finish = async (save) => {
      if (finished) return;
      finished = true;
      const newName = input.value.trim();
      if (save && newName && newName !== currentName && catId) {
        try {
          await fetch(`${this.categoriesEndpoint}/${encodeURIComponent(catId)}`, {
            method: 'PUT',
            headers: this.getHeaders(),
            body: JSON.stringify({ name: newName }),
          });
          labelEl.textContent = newName;
          labelEl.title = newName;
          if (window.Swal) {
            window.Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'success',
              title: window.ForumDesignerI18n?.category_rename_success || 'Kategori adı güncellendi',
              showConfirmButton: false,
              timer: 1500,
            });
          }
        } catch (_) {}
      }
      input.replaceWith(labelEl);
    };

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') finish(true);
      if (e.key === 'Escape') finish(false);
    });
    input.addEventListener('blur', () => finish(true));
  }

  async handleCategoryMove(evt) {
    const itemEl = evt?.item;
    const toList = evt?.to;
    if (!itemEl || !toList || !this.categoriesEndpoint) return;

    const catId = parseInt(itemEl.dataset.categoryId, 10);
    const parentIdRaw = toList.dataset.parentId;
    const newParentId = parentIdRaw ? parseInt(parentIdRaw, 10) : null;
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0;

    if (catId === newParentId) {
      if (window.Swal) {
        window.Swal.fire({
          icon: 'warning',
          title: window.ForumDesignerI18n?.category_self_parent_error || 'Kategori kendisinin alt kategorisi olamaz.',
        });
      }
      this.renderCategories();
      return;
    }

    try {
      await fetch(`${this.categoriesEndpoint}/${encodeURIComponent(String(catId))}`, {
        method: 'PUT',
        headers: this.getHeaders(),
        body: JSON.stringify({
          parent_id: newParentId,
          order_position: newIndex,
        }),
      });

      if (window.Swal) {
        window.Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: window.ForumDesignerI18n?.category_move_success || 'Kategori taşındı',
          showConfirmButton: false,
          timer: 1500,
        });
      }
      await this.renderCategories();
    } catch (_) {
      this.renderCategories();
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

    const statsGrid = document.querySelector('.statistics-grid');
    if (statsGrid) {
      const statsSortable = await this.sortableAdapter.makeSortable(statsGrid, 'canvas-stats-items', {
        draggable: '.stat-metric-card',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'a, button, input, select, textarea, [contenteditable]',
        preventOnFilter: false,
        onEnd: (evt) => this.handleStatsItemMove(evt),
      });
      if (statsSortable) {
        this.canvasSortables.push(statsSortable);
      }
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
        onEnd: (evt) => this.handleCanvasCategoryMove(evt),
      });
      if (catSortable) {
        this.canvasSortables.push(catSortable);
      }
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

    const headerNav = document.querySelector('.site-header__nav, .navbar.site-header__nav');
    if (headerNav) {
      const navSortable = await this.sortableAdapter.makeSortable(headerNav, 'canvas-header-nav', {
        draggable: '[data-nav-item-id], .dropdown, .site-header__nav-link',
        handle: null,
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: '',
        preventOnFilter: false,
        onEnd: (evt) => this.handleCanvasHeaderNavMove(evt),
      });
      if (navSortable) {
        this.canvasSortables.push(navSortable);
      }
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
        onEnd: (evt) => this.handleCanvasListItemMove(evt),
      });
      if (itemsSortable) {
        this.canvasSortables.push(itemsSortable);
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
      const secKey = sec.dataset.shellSection || '';
      if (!secKey.startsWith('shell-') && !['header', 'main', 'stats', 'footer'].includes(secKey)) {
        return;
      }
      if (!sec.querySelector(':scope > .section-drag-handle')) {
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

    document.querySelectorAll('.stat-metric-card').forEach((card) => {
      if (!card.querySelector(':scope > .builder-drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'builder-drag-handle';
        handle.title = window.ForumDesignerI18n?.drag_stat_card || 'İstatistik Kartını Taşı';
        handle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        card.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('.category-card').forEach((card) => {
      if (!card.querySelector(':scope > .category-card__drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'category-card__drag-handle builder-drag-handle';
        handle.title = window.ForumDesignerI18n?.drag_category || 'Kategoriyi Taşı';
        handle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        card.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('.builder-widget-wrapper, [data-shell-widget], [data-builder-section], [data-builder-col]').forEach((el) => {
      const nodeId = el.dataset.shellWidget || el.dataset.widgetId || el.dataset.builderSection || el.dataset.builderCol || el.id;
      if (!nodeId) return;
      const { node } = this.findNode(nodeId);
      if (!el.querySelector(':scope > .builder-element-toolbar')) {
        const toolbar = this.buildElementToolbarHtml(node || { id: nodeId, name: nodeId });
        el.insertAdjacentHTML('afterbegin', toolbar);
      }
      const isVisible = node?.props?.visible !== false;
      el.classList.toggle('builder-node--hidden', !isVisible);
      if (!isVisible) {
        el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || 'Gizli bileşen';
      }
    });

    this.injectCanvasAddButtons();
  }

  removeCanvasDragHandles() {
    document.querySelectorAll('.builder-element-toolbar, .builder-drag-handle, .section-drag-handle, .footer-col-drag-handle, .sidebar-section-drag-handle, .inner-section-drag-handle, .category-drag-handle, .category-card__drag-handle, .builder-add-component-zone').forEach((h) => h.remove());
    document.querySelectorAll('.builder-node--hidden').forEach((el) => {
      el.classList.remove('builder-node--hidden');
      delete el.dataset.hiddenHint;
    });
  }

  async handleCanvasCategoryMove(evt) {
    const itemEl = evt?.item;
    const grid = evt?.to;
    if (!itemEl || !grid || !this.categoriesEndpoint) return;

    const cards = Array.from(grid.querySelectorAll('.category-card'));
    const updates = [];

    cards.forEach((card, index) => {
      let id = card.dataset.categoryId;
      if (!id && card.dataset.href) {
        const match = card.dataset.href.match(/\/(\d+)(?:[/?#]|$)/);
        if (match) id = match[1];
      }
      if (id) {
        updates.push({
          id: parseInt(id, 10),
          order_position: index,
        });
      }
    });

    if (updates.length === 0) return;

    try {
      await Promise.all(
        updates.map((u) =>
          fetch(`${this.categoriesEndpoint}/${encodeURIComponent(String(u.id))}`, {
            method: 'PUT',
            headers: this.getHeaders(),
            body: JSON.stringify({ order_position: u.order_position }),
          })
        )
      );

      if (window.Swal) {
        window.Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: window.ForumDesignerI18n?.category_reordered || window.ForumDesignerI18n?.category_move_success || 'Kategori sırası güncellendi.',
          showConfirmButton: false,
          timer: 1500,
        });
      }

      await this.renderCategories();
    } catch (_) {
      await this.renderCategories();
    }
  }

  injectCanvasAddButtons() {
    document.querySelectorAll('.builder-add-component-zone').forEach((z) => z.remove());
    const containers = document.querySelectorAll('[data-shell-container], [data-builder-col], .builder-column');
    for (const col of containers) {
      if (col.classList.contains('site-footer__grid') || col.dataset.shellContainer === 'footer-columns') continue;
      const colId = col.dataset.shellContainer || col.dataset.builderCol || col.id;
      const zone = document.createElement('div');
      zone.className = 'builder-add-component-zone';
      zone.dataset.containerId = colId || '';
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'builder-add-component-btn';
      btn.innerHTML = `<i class="fa-solid fa-circle-plus"></i> <span>${window.ForumDesignerI18n?.add_component_zone || '+ Yeni Bileşen Ekle'}</span>`;
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.openComponentPicker(col);
      });
      zone.appendChild(btn);
      col.appendChild(zone);
    }
  }

  openComponentPicker(targetCol) {
    if (!Array.isArray(this.catalog) || this.catalog.length === 0) {
      this.switchTab('catalog');
      return;
    }

    if (window.Swal) {
      const itemsHtml = this.catalog.map((c) => {
        const keyName = c.name ? c.name.replace(/-/g, '_') : '';
        const label = window.ForumDesignerI18n?.[`widget_${keyName}`] || c.name;
        const icon = c.icon ? (c.icon.startsWith('fa-') ? c.icon : `fa-${c.icon}`) : 'fa-cube';
        return `
          <div class="quick-picker-card" data-comp-name="${c.name}">
            <div class="quick-picker-icon"><i class="fa-solid ${icon}"></i></div>
            <div class="min-w-0 flex-1">
              <div class="font-bold text-xs truncate text-white">${label}</div>
              <div class="text-[10px] text-muted truncate">${window.ForumDesignerI18n?.add_to_canvas || 'Sayfaya Ekle'}</div>
            </div>
            <i class="fa-solid fa-plus text-primary text-xs ml-auto"></i>
          </div>
        `;
      }).join('');

      window.Swal.fire({
        title: window.ForumDesignerI18n?.quick_picker_title || 'Bileşen Seçin',
        html: `<p class="text-xs text-muted mb-3">${window.ForumDesignerI18n?.quick_picker_desc || 'Eklemek istediğiniz bileşeni seçin:'}</p><div class="quick-picker-grid">${itemsHtml}</div>`,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: window.ForumDesignerI18n?.cancel_btn || 'İptal',
        customClass: {
          popup: 'bg-slate-900 border border-slate-700 text-white rounded-xl shadow-2xl max-w-lg',
        },
        didOpen: (modal) => {
          modal.querySelectorAll('.quick-picker-card').forEach((card) => {
            card.addEventListener('click', () => {
              const compName = card.dataset.compName;
              if (compName) {
                window.Swal.close();
                this.addComponentToColumn(compName, targetCol);
                if (window.Swal) {
                  window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: window.ForumDesignerI18n?.component_added || 'Bileşen başarıyla eklendi.',
                    showConfirmButton: false,
                    timer: 1500,
                  });
                }
              }
            });
          });
        },
      });
    } else {
      this.switchTab('catalog');
    }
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

  handleStatsItemMove(evt) {
    const grid = evt?.to || evt?.target || document.querySelector('.statistics-grid');
    if (!grid || !this.draft) return;
    const cards = Array.from(grid.querySelectorAll('.stat-metric-card'));
    const order = cards.map((c) => c.dataset.statCard || c.querySelector('.stat-metric-label')?.textContent?.trim() || '');

    if (!this.draft.settings) this.draft.settings = {};
    this.draft.settings.stats_cards_order = order;
    this.recordHistory();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCanvasWidgetMove(evt) {
    const itemEl = evt?.item;
    if (!itemEl || !this.draft?.documents?.shell?.nodes) return;
    const widgetId = itemEl.dataset.shellWidget || itemEl.dataset.widgetId || itemEl.id;
    if (!widgetId) return;

    const toCol = evt.to;
    const isTargetValid = toCol && (toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.classList.contains('builder-column'))
      && !toCol.matches('.site-footer__grid, .site-header__inner, #sidebar-nav, .site-footer__col, .site-footer, .site-header');

    if (!isTargetValid) {
      if (evt.from && evt.from !== evt.to && evt.item) {
        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
      }
      return;
    }

    const targetColId = toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.id;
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
      if (evt.from && evt.from !== evt.to && evt.item) {
        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
      }
      return;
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

    const addZone = col.querySelector(':scope > .builder-add-component-zone');
    if (addZone) {
      col.insertBefore(wrapper, addZone);
    } else {
      col.appendChild(wrapper);
    }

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

    if (targetParentId === nodeId || (targetParentId && targetParentId !== 'root' && isDescendant(nodes, targetParentId, nodeId))) {
      return;
    }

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

    const overrides = this.draft?.documents?.shell?.responsive_overrides?.[this.currentViewport] || {};
    document.querySelectorAll('[data-shell-widget], [data-shell-container]').forEach((el) => {
      const id = el.dataset.shellWidget || el.dataset.widgetId || el.dataset.shellContainer || el.dataset.builderCol;
      if (id && overrides[id]) {
        const ov = overrides[id];
        if (ov.order !== undefined) el.style.order = String(ov.order);
        if (ov.visible !== undefined) {
          el.style.display = ov.visible ? '' : 'none';
        }
      } else {
        el.style.order = '';
        el.style.display = '';
      }
    });

    document.querySelectorAll('.builder-widget-wrapper, [data-shell-widget], [data-builder-section], [data-builder-col]').forEach((el) => {
      const id = el.dataset.shellWidget || el.dataset.widgetId || el.dataset.builderSection || el.dataset.builderCol || el.id;
      if (!id) return;
      const { node } = this.findNode(id);
      if (!node) return;
      const isVisible = node.props?.visible !== false;
      el.classList.toggle('builder-node--hidden', !isVisible);
      if (!isVisible) {
        el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || 'Gizli bileşen';
      } else {
        delete el.dataset.hiddenHint;
      }
      const visIcon = el.querySelector('.builder-toolbar-btn--toggle-visibility i');
      if (visIcon) {
        visIcon.className = `fa-solid ${isVisible ? 'fa-eye' : 'fa-eye-slash'}`;
      }
    });
  }

  selectNode(nodeId, scope = null) {
    this.selectedNodeId = nodeId;

    document.querySelectorAll('.builder-widget-wrapper.designer-selected, [data-builder-section].designer-selected, [data-builder-col].designer-selected').forEach((el) => {
      el.classList.remove('designer-selected');
    });
    document.querySelectorAll('.designer-tree-node.selected').forEach((el) => {
      el.classList.remove('selected');
    });

    const canvasWidget = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`);
    if (canvasWidget) {
      canvasWidget.classList.add('designer-selected');
    }

    const treeNode = this.panel.querySelector(`.designer-tree-node[data-node-id="${nodeId}"]`);
    if (treeNode) {
      treeNode.classList.add('selected');
    }

    const { node, scope: foundScope } = this.findNode(nodeId, scope);
    this.selectedScope = foundScope || 'shell';
    this.renderPropertyEditor(node);
    this.switchTab('properties');
  }

  clearSelection() {
    this.selectedNodeId = null;
    document.querySelectorAll('.builder-widget-wrapper.designer-selected, [data-builder-section].designer-selected, [data-builder-col].designer-selected').forEach((el) => {
      el.classList.remove('designer-selected');
    });
    document.querySelectorAll('.designer-tree-node.selected').forEach((el) => {
      el.classList.remove('selected');
    });
    this.renderPropertyEditor(null);
  }

  findNodeById(list, id) {
    if (!Array.isArray(list) || !id) return null;
    for (const item of list) {
      if (item.id === id) return item;
      if (Array.isArray(item.children)) {
        const found = this.findNodeById(item.children, id);
        if (found) return found;
      }
    }
    return null;
  }

  findNode(id, preferredScope = null) {
    if (!id || !this.draft?.documents) return { node: null, scope: null };
    if (preferredScope && this.draft.documents[preferredScope]?.nodes) {
      const node = this.findNodeById(this.draft.documents[preferredScope].nodes, id);
      if (node) return { node, scope: preferredScope };
    }
    const res = findNodeInDocuments(this.draft.documents, id);
    if (res) return res;
    if (this.draft.documents.shell?.nodes) {
      const node = this.findNodeById(this.draft.documents.shell.nodes, id);
      if (node) return { node, scope: 'shell' };
    }
    return { node: null, scope: null };
  }

  getNodePath(nodeId, scope = 'shell') {
    const doc = this.draft?.documents?.[scope || 'shell'];
    if (!doc || !Array.isArray(doc.nodes)) return [];
    const search = (list, targetId, currentPath) => {
      for (const item of list) {
        const next = [...currentPath, item];
        if (item.id === targetId) return next;
        if (Array.isArray(item.children)) {
          const res = search(item.children, targetId, next);
          if (res) return res;
        }
      }
      return null;
    };
    return search(doc.nodes, nodeId, []) || [];
  }

  buildBreadcrumbHtml(node, scope = 'shell') {
    if (!node) return '';
    const path = this.getNodePath(node.id, scope);
    if (!path || path.length === 0) return '';
    const items = path.map((item, idx) => {
      const isLast = idx === path.length - 1;
      const info = this.getNodeDisplayInfo(item);
      const title = this.escapeHtml(info.label || item.name || item.id);
      if (isLast) {
        return `<span class="designer-breadcrumb__item designer-breadcrumb__item--active">${title}</span>`;
      }
      return `<span class="designer-breadcrumb__item" data-breadcrumb-node-id="${item.id}">${title}</span><span class="designer-breadcrumb__sep"><i class="fa-solid fa-chevron-right"></i></span>`;
    }).join('');
    return `<div class="designer-breadcrumb">${items}</div>`;
  }

  getAllDraftWidgets() {
    const nodes = this.draft?.documents?.shell?.nodes || this.draft?.nodes || [];
    const widgets = [];
    const traverse = (item) => {
      if (!item) return;
      if (item.type === 'widget' || item.name?.startsWith('custom-') || item.name?.startsWith('widget_')) {
        widgets.push(item);
      }
      if (Array.isArray(item.children)) {
        item.children.forEach(traverse);
      }
    };
    nodes.forEach(traverse);
    return widgets;
  }

  renderPropertyEditor(node) {
    const container = this.panel.querySelector('#designer-properties-container');
    if (!container) return;

    if (!node) {
      const allWidgets = this.getAllDraftWidgets();
      let selectHtml = '';
      if (allWidgets.length > 0) {
        selectHtml = `
          <div class="mt-4 p-3 rounded-xl border border-border bg-surface/60 space-y-2">
            <label class="text-xs font-semibold text-text-main block">${window.ForumDesignerI18n?.quick_picker_title || 'Bileşen Seçin'}</label>
            <select class="designer-input designer-prop-select w-full text-xs" id="designer-quick-node-select">
              <option value="">-- ${window.ForumDesignerI18n?.quick_picker_desc || 'Bileşen seçin'} --</option>
              ${allWidgets.map((w) => {
                const info = this.getNodeDisplayInfo(w);
                return `<option value="${w.id}">${info.label} (${w.id})</option>`;
              }).join('')}
            </select>
          </div>
        `;
      }
      container.innerHTML = `
        <div class="status-card status-card--neutral status-card--compact">
          <div class="status-card__icon"><i class="fa-solid fa-arrow-pointer"></i></div>
          <div class="status-card__content"><p class="status-card__message">${window.ForumDesignerI18n?.no_component_selected || 'Bileşen seçiniz.'}</p></div>
        </div>
        ${selectHtml}
      `;
      const quickSelect = container.querySelector('#designer-quick-node-select');
      if (quickSelect) {
        quickSelect.addEventListener('change', (e) => {
          const selectedId = e.target.value;
          if (selectedId) {
            this.selectNode(selectedId);
          }
        });
      }
      return;
    }

    const catalogItem = this.catalog.find((c) => c.name === node.name) || {};
    const editableProps = catalogItem.editable_props || this.getFallbackEditableProps(node.name);
    const { icon, label } = this.getNodeDisplayInfo(node);
    const editingTitle = (window.ForumDesignerI18n?.editing_props_for || ':name Özellikleri').replace(':name', label);
    const breadcrumbHtml = this.buildBreadcrumbHtml(node, this.selectedScope || 'shell');

    const isOverride = this.currentViewport !== 'desktop';
    const overrideBadge = isOverride
      ? `<div class="flex items-center justify-between p-2 mb-2 rounded bg-amber-500/10 border border-amber-500/20 text-xs text-amber-500">
           <span>${this.currentViewport.toUpperCase()} Override</span>
           <button type="button" class="btn btn--ghost btn--xs text-amber-500 hover:underline" data-action="reset-responsive-override">
             <i class="fa-solid fa-rotate-left mr-1"></i><span>${window.ForumDesignerI18n?.reset_override || 'Ortak düzene dön'}</span>
           </button>
         </div>`
      : '';

    let fieldsHtml = '';
    const propKeys = Object.keys(editableProps);

    if (propKeys.length === 0) {
      fieldsHtml = `
        <div class="designer-empty-props-hint">
          <i class="fa-solid fa-sliders"></i>
          <p class="font-medium">${window.ForumDesignerI18n?.no_editable_props_hint || 'Bu bileşenin düzenlenebilir özelliği bulunmuyor.'}</p>
        </div>
      `;
    } else {
      for (const propKey of propKeys) {
        const rawPropType = editableProps[propKey];
        const propType = typeof rawPropType === 'object' && rawPropType !== null ? (rawPropType.type || 'text') : String(rawPropType || 'text');
        const propLabel = window.ForumDesignerI18n?.[`prop_${propKey}`] || (rawPropType?.label || propKey);
        const vpOverrides = isOverride ? (this.draft?.documents?.shell?.responsive_overrides?.[this.currentViewport]?.[node.id] || {}) : {};
        const currentVal = vpOverrides[propKey] ?? node.props?.[propKey] ?? catalogItem.default_props?.[propKey] ?? '';

        fieldsHtml += `<div class="designer-prop-field">`;
        fieldsHtml += `<label class="designer-prop-label">${propLabel}</label>`;

        if (propType === 'text') {
          fieldsHtml += `<input type="text" class="designer-prop-input" data-prop-key="${propKey}" value="${this.escapeAttr(String(currentVal))}" />`;
        } else if (propType === 'url') {
          fieldsHtml += `<input type="url" class="designer-prop-input" data-prop-key="${propKey}" placeholder="https://" value="${this.escapeAttr(String(currentVal))}" />`;
        } else if (propType === 'number') {
          const min = typeof rawPropType === 'object' && rawPropType?.min !== undefined ? ` min="${rawPropType.min}"` : '';
          const max = typeof rawPropType === 'object' && rawPropType?.max !== undefined ? ` max="${rawPropType.max}"` : '';
          fieldsHtml += `<input type="number" class="designer-prop-input" data-prop-key="${propKey}" value="${currentVal !== '' ? Number(currentVal) : ''}"${min}${max} />`;
        } else if (propType === 'textarea') {
          fieldsHtml += `<textarea class="designer-prop-input" rows="3" data-prop-key="${propKey}">${this.escapeHtml(String(currentVal))}</textarea>`;
        } else if (propType === 'wysiwyg' || propType === 'richtext') {
          fieldsHtml += `
            <div class="designer-mini-toolbar">
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="bold"><i class="fa-solid fa-bold"></i></button>
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="italic"><i class="fa-solid fa-italic"></i></button>
              <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="underline"><i class="fa-solid fa-underline"></i></button>
            </div>
            <div contenteditable="true" class="designer-prop-wysiwyg designer-input" data-prop-key="${propKey}">${String(currentVal)}</div>
          `;
        } else if (propType === 'toggle' || propType === 'boolean') {
          const isChecked = Boolean(currentVal === true || currentVal === 'true' || currentVal === 1 || currentVal === '1');
          fieldsHtml += `
            <label class="designer-switch">
              <input type="checkbox" class="designer-prop-toggle" data-prop-key="${propKey}" ${isChecked ? 'checked' : ''} />
              <span class="designer-slider"></span>
            </label>
          `;
        } else if (propType.startsWith('select:') || propType === 'select') {
          const options = propType.startsWith('select:')
            ? propType.replace('select:', '').split(',')
            : (Array.isArray(rawPropType?.options) ? rawPropType.options : []);
          fieldsHtml += `<select class="designer-prop-input designer-prop-select" data-prop-key="${propKey}">`;
          for (const opt of options) {
            const optVal = typeof opt === 'object' && opt !== null ? opt.value : opt;
            const optText = typeof opt === 'object' && opt !== null ? opt.label : opt;
            const isSelected = String(currentVal) === String(optVal) ? ' selected' : '';
            const optLabel = window.ForumDesignerI18n?.[`variant_${optText}`]
              || window.ForumDesignerI18n?.[`target_${optText}`]
              || window.ForumDesignerI18n?.[`height_${optText}`]
              || window.ForumDesignerI18n?.[`align_${optText}`]
              || window.ForumDesignerI18n?.[`style_${optText}`]
              || optText;
            fieldsHtml += `<option value="${optVal}"${isSelected}>${optLabel}</option>`;
          }
          fieldsHtml += `</select>`;
        } else if (propType === 'color') {
          fieldsHtml += `<input type="color" class="designer-prop-color" data-prop-key="${propKey}" value="${currentVal || '#6366f1'}" />`;
        } else if (propType === 'sortable-list') {
          const items = Array.isArray(currentVal) ? currentVal : [];
          fieldsHtml += `<div class="designer-sortable-list flex flex-col gap-1.5" data-prop-key="${propKey}">`;
          items.forEach((item, idx) => {
            const itemVal = typeof item === 'object' && item !== null ? (item.title || item.name || item.id || JSON.stringify(item)) : String(item);
            fieldsHtml += `
              <div class="designer-sortable-item flex items-center gap-1">
                <button type="button" class="btn btn--ghost btn--xs btn-move-item-up" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-arrow-up"></i></button>
                <button type="button" class="btn btn--ghost btn--xs btn-move-item-down" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-arrow-down"></i></button>
                <input type="text" class="designer-prop-input designer-list-item-input flex-1 text-xs" data-prop="${propKey}" data-index="${idx}" value="${this.escapeAttr(itemVal)}" />
                <button type="button" class="btn btn--ghost btn--xs text-danger btn-remove-item" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-times"></i></button>
              </div>
            `;
          });
          fieldsHtml += `
            <button type="button" class="btn btn--outline btn--xs mt-1 w-full btn-add-item" data-prop="${propKey}">
              <i class="fa-solid fa-plus mr-1"></i><span>${window.ForumDesignerI18n?.add_item || 'Ekle'}</span>
            </button>
          </div>`;
        }
        fieldsHtml += `</div>`;
      }
    }

    container.innerHTML = `
      ${breadcrumbHtml}
      <div class="designer-props-card">
        <div class="designer-props-card__header">
          <div class="flex items-center gap-2">
            <i class="fa-solid ${icon} text-sm"></i>
            <span class="font-bold text-xs">${editingTitle}</span>
          </div>
          <span class="text-[10px] text-text-muted">${node.id}</span>
        </div>
        <div class="designer-props-card__body">
          ${overrideBadge}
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
        const val = e.target.type === 'number' ? (e.target.value === '' ? '' : Number(e.target.value)) : e.target.value;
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

    container.querySelectorAll('.btn-add-item').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        node.props = node.props || {};
        node.props[key] = Array.isArray(node.props[key]) ? [...node.props[key], ''] : [''];
        this.renderPropertyEditor(node);
        this.updateCanvasWidgetPreview(node);
        this.triggerAutoSave();
      });
    });

    container.querySelectorAll('.btn-remove-item').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        const idx = parseInt(e.currentTarget.dataset.index, 10);
        if (Array.isArray(node.props?.[key])) {
          node.props[key].splice(idx, 1);
          this.renderPropertyEditor(node);
          this.updateCanvasWidgetPreview(node);
          this.triggerAutoSave();
        }
      });
    });

    container.querySelectorAll('.btn-move-item-up').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        const idx = parseInt(e.currentTarget.dataset.index, 10);
        if (Array.isArray(node.props?.[key]) && idx > 0) {
          const tmp = node.props[key][idx];
          node.props[key][idx] = node.props[key][idx - 1];
          node.props[key][idx - 1] = tmp;
          this.renderPropertyEditor(node);
          this.updateCanvasWidgetPreview(node);
          this.triggerAutoSave();
        }
      });
    });

    container.querySelectorAll('.btn-move-item-down').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        const idx = parseInt(e.currentTarget.dataset.index, 10);
        if (Array.isArray(node.props?.[key]) && idx < node.props[key].length - 1) {
          const tmp = node.props[key][idx];
          node.props[key][idx] = node.props[key][idx + 1];
          node.props[key][idx + 1] = tmp;
          this.renderPropertyEditor(node);
          this.updateCanvasWidgetPreview(node);
          this.triggerAutoSave();
        }
      });
    });

    container.querySelectorAll('.designer-list-item-input').forEach((input) => {
      input.addEventListener('input', (e) => {
        const key = e.target.dataset.prop;
        const idx = parseInt(e.target.dataset.index, 10);
        if (Array.isArray(node.props?.[key])) {
          node.props[key][idx] = e.target.value;
          this.updateCanvasWidgetPreview(node);
          this.triggerAutoSave();
        }
      });
    });

    const resetOverrideBtn = container.querySelector('[data-action="reset-responsive-override"]');
    if (resetOverrideBtn) {
      resetOverrideBtn.addEventListener('click', () => {
        if (this.draft?.documents?.shell?.responsive_overrides?.[this.currentViewport]?.[node.id]) {
          delete this.draft.documents.shell.responsive_overrides[this.currentViewport][node.id];
          this.renderPropertyEditor(node);
          this.syncCanvasFromDraft();
          this.triggerAutoSave();
        }
      });
    }

    const deleteBtn = container.querySelector('[data-action="delete-node"]');
    if (deleteBtn) {
      deleteBtn.addEventListener('click', () => this.deleteNode(node.id));
    }
  }

  updateNodeProp(nodeId, propKey, value) {
    const node = this.findNodeById(this.draft?.documents?.shell?.nodes || [], nodeId);
    if (!node) return;

    if (this.currentViewport !== 'desktop') {
      this.draft.documents.shell.responsive_overrides = this.draft.documents.shell.responsive_overrides || {};
      this.draft.documents.shell.responsive_overrides[this.currentViewport] = this.draft.documents.shell.responsive_overrides[this.currentViewport] || {};
      this.draft.documents.shell.responsive_overrides[this.currentViewport][nodeId] = this.draft.documents.shell.responsive_overrides[this.currentViewport][nodeId] || {};
      this.draft.documents.shell.responsive_overrides[this.currentViewport][nodeId][propKey] = value;
    } else {
      node.props = node.props || {};
      node.props[propKey] = value;
    }

    this.updateCanvasWidgetPreview(node);
    this.syncCanvasFromDraft();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  buildElementToolbarHtml(node) {
    const i18n = window.ForumDesignerI18n || {};
    const info = this.getNodeDisplayInfo(node || {});
    const isVisible = node?.props?.visible !== false;
    const eyeIcon = isVisible ? 'fa-eye' : 'fa-eye-slash';
    const title = this.escapeHtml(info.label || node?.name || node?.id || '');
    return `
      <div class="builder-element-toolbar" data-toolbar-node-id="${node?.id || ''}">
        <span class="builder-drag-handle" title="${i18n.drag_handle_label || 'Taşı'}"><i class="fa-solid fa-grip-vertical"></i></span>
        <span class="builder-toolbar-title">${title}</span>
        <button type="button" class="builder-toolbar-btn builder-toolbar-btn--toggle-visibility" data-action="toggle-visibility" title="${i18n.toggle_visibility || 'Görünürlük'}">
          <i class="fa-solid ${eyeIcon}"></i>
        </button>
        <button type="button" class="builder-toolbar-btn builder-toolbar-btn--delete" data-action="delete-node" title="${i18n.delete_btn || 'Sil'}">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    `;
  }

  async fetchWidgetPreviewHtml(node) {
    if (!this.previewFragmentEndpoint) {
      return this.renderWidgetPreviewHtml(node);
    }
    try {
      const response = await fetch(this.previewFragmentEndpoint, {
        method: 'POST',
        headers: this.getHeaders(),
        body: JSON.stringify({
          component: node.name,
          props: node.props || {},
          node_id: node.id,
          scope: this.selectedScope || 'shell',
        }),
      });
      if (response.ok) {
        const json = await response.json();
        const data = json.data || json;
        if (data && data.html) {
          return data.html;
        }
      }
    } catch (_) {}
    return this.renderWidgetPreviewHtml(node);
  }

  updateCanvasWidgetPreview(node) {
    const wrapper = document.querySelector(`[data-shell-widget="${node.id}"], [data-widget-id="${node.id}"]`);
    if (!wrapper) return;
    const isVisible = node.props?.visible !== false;
    wrapper.classList.toggle('builder-node--hidden', !isVisible);
    if (!isVisible) {
      wrapper.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || 'Gizli bileşen';
    } else {
      delete wrapper.dataset.hiddenHint;
    }

    const localPreview = this.renderWidgetPreviewHtml(node);
    const toolbarHtml = this.buildElementToolbarHtml(node);
    wrapper.innerHTML = `${toolbarHtml}${localPreview}`;

    if (this.previewFragmentEndpoint && typeof fetch === 'function') {
      this.fetchWidgetPreviewHtml(node).then((serverHtml) => {
        if (serverHtml && serverHtml !== localPreview && wrapper.isConnected) {
          wrapper.innerHTML = `${toolbarHtml}${serverHtml}`;
        }
      }).catch(() => {});
    }
  }

  toggleNodeVisibility(nodeId) {
    const { node, scope } = this.findNode(nodeId);
    if (!node) return;

    const targetDoc = this.draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes)) {
      const cmd = new ToggleVisibilityCommand(targetDoc.nodes, nodeId);
      this.commandManager.execute(cmd);
    } else {
      node.props = node.props || {};
      node.props.visible = node.props.visible === false;
    }

    const isVisible = node.props?.visible !== false;
    const canvasEl = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`);
    if (canvasEl) {
      canvasEl.classList.toggle('builder-node--hidden', !isVisible);
      if (!isVisible) {
        canvasEl.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || 'Gizli bileşen';
      } else {
        delete canvasEl.dataset.hiddenHint;
      }
      const visIcon = canvasEl.querySelector('.builder-toolbar-btn--toggle-visibility i');
      if (visIcon) {
        visIcon.className = `fa-solid ${isVisible ? 'fa-eye' : 'fa-eye-slash'}`;
      }
    }

    this.renderTree();
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  async confirmAndDeleteNode(nodeId) {
    const { node, scope } = this.findNode(nodeId);
    if (!node) return;

    const i18n = window.ForumDesignerI18n || {};
    const info = this.getNodeDisplayInfo(node);
    const title = info.label || node.name || node.id;
    const childCount = Array.isArray(node.children) ? node.children.length : 0;

    const confirmText = childCount > 0
      ? (i18n.delete_with_children_text || ':name adlı bileşeni ve içindeki :count alt öğeyi silmek istediğinizden emin misiniz?')
          .replace(':name', title)
          .replace(':count', String(childCount))
      : (i18n.delete_element_text || ':name adlı bileşeni silmek istediğinizden emin misiniz?')
          .replace(':name', title);

    if (window.Swal) {
      const res = await window.Swal.fire({
        icon: 'warning',
        title: i18n.delete_element_title || 'Bileşeni Sil',
        text: confirmText,
        showCancelButton: true,
        confirmButtonText: i18n.delete_btn || 'Sil',
        cancelButtonText: i18n.cancel_btn || 'İptal',
        confirmButtonColor: '#ef4444',
      });
      if (!res.isConfirmed) return;
    }

    const targetDoc = this.draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes)) {
      const cmd = new RemoveNodeCommand(targetDoc.nodes, nodeId);
      this.commandManager.execute(cmd);
    } else {
      const removeRecursive = (list, id) => {
        for (let i = 0; i < list.length; i++) {
          if (list[i].id === id) return list.splice(i, 1)[0];
          if (Array.isArray(list[i].children)) {
            const f = removeRecursive(list[i].children, id);
            if (f) return f;
          }
        }
        return null;
      };
      if (this.draft?.documents?.shell?.nodes) {
        removeRecursive(this.draft.documents.shell.nodes, nodeId);
      }
    }

    const el = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`);
    if (el) el.remove();

    if (this.selectedNodeId === nodeId) {
      this.clearSelection();
    }

    this.recordHistory();
    this.renderTree();
    this.renderPropertyEditor(null);
    this.hasChanges = true;
    this.triggerAutoSave();
  }

  async deleteNode(nodeId) {
    return this.confirmAndDeleteNode(nodeId);
  }

  handleCanvasHeaderNavMove(evt) {
    const nav = evt?.to || evt?.target || document.querySelector('.site-header__nav, .navbar.site-header__nav');
    if (!nav) return;
    const items = Array.from(nav.querySelectorAll(':scope > [data-nav-item-id], :scope > .dropdown, :scope > .site-header__nav-link')).map((el) => {
      return el.dataset.navItemId || el.dataset.navRoute || el.dataset.navPath || el.textContent.trim();
    }).filter(Boolean);

    this.draft.settings = this.draft.settings || {};
    const oldOrder = this.draft.settings.nav_order ? [...this.draft.settings.nav_order] : [];
    const cmd = new ReorderItemsCommand(this.draft.settings, 'nav_order', items, oldOrder);
    this.commandManager.execute(cmd);

    if (this.draft.documents?.shell) {
      this.draft.documents.shell.settings = this.draft.documents.shell.settings || {};
      this.draft.documents.shell.settings.nav_order = items;
    }

    this.hasChanges = true;
    this.triggerAutoSave();
  }

  handleCanvasListItemMove(evt) {
    const listEl = evt?.to || evt?.target;
    if (!listEl) return;
    const items = Array.from(listEl.querySelectorAll(':scope > [data-item-id]')).map((el) => {
      const raw = el.dataset.itemId;
      const num = parseInt(raw, 10);
      return isNaN(num) ? raw : num;
    }).filter(Boolean);

    const widgetWrapper = listEl.closest('.builder-widget-wrapper, [data-shell-widget], [data-widget-id]');
    const widgetId = widgetWrapper?.dataset?.shellWidget || widgetWrapper?.dataset?.widgetId;
    if (!widgetId) return;

    const { node, scope } = this.findNode(widgetId);
    if (!node) return;

    const targetDoc = this.draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes)) {
      const oldOrder = Array.isArray(node.props?.manual_order) ? [...node.props.manual_order] : [];
      const cmd = new ReorderItemsCommand(targetDoc.nodes, widgetId, items, oldOrder, 'manual_order');
      this.commandManager.execute(cmd);
    } else {
      node.props = node.props || {};
      node.props.manual_order = items;
    }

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

    if (name === 'custom-countdown' || name === 'countdown') {
      const title = esc(p.title || 'Special Event Countdown');
      const desc = p.description ? `<p class="text-[11px] text-text-muted mt-1 mb-0">${esc(p.description)}</p>` : '';
      return `<div class="p-4 mb-3 rounded-xl border border-border bg-surface text-center shadow-sm"><div class="text-xs font-bold mb-2 uppercase tracking-wide text-primary">${title}</div><div class="flex items-center justify-center gap-2"><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">d</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">h</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">m</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">s</span></div></div>${desc}</div>`;
    }

    if (name === 'custom-progress' || name === 'progress') {
      const label = esc(p.label || 'Progress');
      const percent = Math.min(100, Math.max(0, parseInt(p.percent, 10) || 50));
      return `<div class="p-3 mb-3 rounded-xl border border-border bg-surface shadow-sm"><div class="flex justify-between items-center text-xs mb-1.5 font-semibold"><span>${label}</span><span class="text-primary font-bold">${percent}%</span></div><div class="w-full bg-base-200 rounded-full h-2.5 overflow-hidden"><div class="bg-primary h-2.5 rounded-full transition-all" style="width: ${percent}%"></div></div></div>`;
    }

    if (name === 'custom-tabs' || name === 'tabs') {
      const tab1 = esc(p.tab1_title || 'Tab 1');
      const tab2 = esc(p.tab2_title || 'Tab 2');
      const c1 = esc(p.tab1_content || 'Tab 1 content');
      return `<div class="mb-3 border border-border rounded-xl bg-surface p-3 shadow-sm"><div class="flex border-b border-border/60 pb-2 mb-2 gap-2"><span class="px-2.5 py-1 rounded-lg bg-primary/10 text-primary text-xs font-semibold">${tab1}</span><span class="px-2.5 py-1 rounded-lg text-text-muted text-xs">${tab2}</span></div><div class="text-xs text-text-muted leading-relaxed">${c1}</div></div>`;
    }

    if (name === 'custom-quote' || name === 'quote') {
      const quote = esc(p.quote || 'Inspiring quote here.');
      const author = esc(p.author || 'Author Name');
      const role = p.role ? `<span class="text-[11px] text-text-muted block">${esc(p.role)}</span>` : '';
      return `<blockquote class="p-4 mb-3 rounded-xl border-l-4 border-primary bg-surface/70 border border-border shadow-sm"><p class="text-xs italic text-text-main mb-2">"${quote}"</p><footer class="text-xs font-bold text-primary">— ${author}${role}</footer></blockquote>`;
    }

    if (name === 'custom-embed' || name === 'embed') {
      const title = esc(p.title || 'Embedded Content');
      const url = esc(p.url || 'https://example.com');
      return `<div class="p-4 mb-3 rounded-xl border-2 border-dashed border-border bg-surface/50 text-center"><i class="fa-solid fa-code text-xl text-primary/70 mb-1.5 block"></i><span class="text-xs font-bold block">${title}</span><span class="text-[10px] text-text-muted truncate block">${url}</span></div>`;
    }

    if (name === 'custom-stats-grid' || name === 'stats-grid') {
      const s1 = esc(p.stat1_label || 'Members');
      const v1 = esc(p.stat1_value || '1,240');
      const s2 = esc(p.stat2_label || 'Topics');
      const v2 = esc(p.stat2_value || '450');
      const s3 = esc(p.stat3_label || 'Posts');
      const v3 = esc(p.stat3_value || '8,900');
      return `<div class="grid grid-cols-3 gap-2 mb-3 p-3 rounded-xl border border-border bg-surface shadow-sm text-center"><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v1}</span><span class="text-[10px] text-text-muted">${s1}</span></div><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v2}</span><span class="text-[10px] text-text-muted">${s2}</span></div><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v3}</span><span class="text-[10px] text-text-muted">${s3}</span></div></div>`;
    }

    if (name === 'custom-cta' || name === 'cta') {
      const title = esc(p.title || 'Join Our Community');
      const sub = esc(p.subtitle || 'Connect with thousands of fellow enthusiasts today.');
      const btn = esc(p.button_text || 'Get Started');
      return `<div class="p-5 mb-3 rounded-xl border border-primary/30 bg-primary/5 text-center shadow-sm space-y-2"><h4 class="font-bold text-base text-text-main mb-1">${title}</h4><p class="text-xs text-text-muted max-w-md mx-auto mb-3">${sub}</p><button type="button" class="btn btn--primary btn--sm"><span>${btn}</span></button></div>`;
    }

    if (name === 'custom-testimonial' || name === 'testimonial') {
      const comment = esc(p.comment || 'Amazing community platform!');
      const author = esc(p.author || 'User Name');
      const role = p.role ? `<span class="text-[10px] text-text-muted block">${esc(p.role)}</span>` : '';
      return `<div class="p-4 mb-3 rounded-xl border border-border bg-surface shadow-sm space-y-2.5"><p class="text-xs italic text-text-muted leading-relaxed">"${comment}"</p><div class="flex items-center gap-2 pt-2 border-t border-border/50"><div class="w-6 h-6 rounded-full bg-primary/20 text-primary text-[10px] font-bold flex items-center justify-center">${author.charAt(0)}</div><div><span class="font-bold text-xs block text-text-main">${author}</span>${role}</div></div></div>`;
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
      'custom-countdown': { title: 'text', target_date: 'text', description: 'textarea' },
      'countdown': { title: 'text', target_date: 'text', description: 'textarea' },
      'custom-progress': { label: 'text', percent: 'text', variant: 'select:primary,success,warning,danger' },
      'progress': { label: 'text', percent: 'text', variant: 'select:primary,success,warning,danger' },
      'custom-tabs': { tab1_title: 'text', tab1_content: 'textarea', tab2_title: 'text', tab2_content: 'textarea' },
      'tabs': { tab1_title: 'text', tab1_content: 'textarea', tab2_title: 'text', tab2_content: 'textarea' },
      'custom-quote': { quote: 'textarea', author: 'text', role: 'text' },
      'quote': { quote: 'textarea', author: 'text', role: 'text' },
      'custom-embed': { url: 'text', title: 'text', height: 'select:sm,md,lg' },
      'embed': { url: 'text', title: 'text', height: 'select:sm,md,lg' },
      'custom-stats-grid': { stat1_label: 'text', stat1_value: 'text', stat2_label: 'text', stat2_value: 'text', stat3_label: 'text', stat3_value: 'text' },
      'stats-grid': { stat1_label: 'text', stat1_value: 'text', stat2_label: 'text', stat2_value: 'text', stat3_label: 'text', stat3_value: 'text' },
      'custom-cta': { title: 'text', subtitle: 'textarea', button_text: 'text', button_url: 'text', variant: 'select:primary,glass,outline' },
      'cta': { title: 'text', subtitle: 'textarea', button_text: 'text', button_url: 'text', variant: 'select:primary,glass,outline' },
      'custom-testimonial': { comment: 'textarea', author: 'text', role: 'text', variant: 'select:default,glass,border' },
      'testimonial': { comment: 'textarea', author: 'text', role: 'text', variant: 'select:default,glass,border' },
      'reply-editor': { title: 'text' },
      'thread-list': { title: 'text' },
      'post-list': { title: 'text' },
      'search-box': { title: 'text' },
      'category-header': { title: 'text' },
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
    if (this.commandManager.canUndo()) {
      this.commandManager.undo();
      this.renderTree();
      this.syncCanvasFromDraft();
      this.updateUndoRedoButtons();
      this.triggerAutoSave();
      return;
    }
    if (this.undoStack.length === 0) return;
    this.redoStack.push(JSON.parse(JSON.stringify(this.draft)));
    this.draft = this.undoStack.pop();
    this.renderTree();
    this.syncCanvasFromDraft();
    this.updateUndoRedoButtons();
    this.triggerAutoSave();
  }

  redo() {
    if (this.commandManager.canRedo()) {
      this.commandManager.redo();
      this.renderTree();
      this.syncCanvasFromDraft();
      this.updateUndoRedoButtons();
      this.triggerAutoSave();
      return;
    }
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
    const canUndo = this.commandManager.canUndo() || this.undoStack.length > 0;
    const canRedo = this.commandManager.canRedo() || this.redoStack.length > 0;
    if (undoBtn) undoBtn.disabled = !canUndo;
    if (redoBtn) redoBtn.disabled = !canRedo;
  }

  triggerAutoSave() {
    this.hasChanges = true;
    this.setSaveStatus('saving', window.ForumDesignerI18n?.status_saving || '');
    clearTimeout(this.saveTimeout);
    this.saveTimeout = setTimeout(() => this.saveDraft(), 800);
  }

  async saveDraft() {
    if (!this.draft) return;
    if (this.isSaving) {
      this.pendingSave = true;
      return;
    }
    this.isSaving = true;
    this.pendingSave = false;

    try {
      const url = this.draftUrl();
      if (!url) return;
      const currentVer = parseInt(this.draft.draft_version, 10) || 1;
      this.draft.draft_version = currentVer;
      this.draft.expected_version = currentVer;

      const response = await fetch(url, {
        method: 'PUT',
        headers: this.getHeaders({
          'X-Expected-Version': String(currentVer),
        }),
        body: JSON.stringify(this.draft),
      });

      if (response.status === 409) {
        try {
          const checkRes = await fetch(url, { headers: this.getHeaders() }).then((r) => r.json()).catch(() => null);
          const serverVer = checkRes?.data?.draft_version;
          if (serverVer && parseInt(serverVer, 10) !== currentVer) {
            this.draft.draft_version = parseInt(serverVer, 10);
            this.draft.expected_version = this.draft.draft_version;
            const retryResp = await fetch(url, {
              method: 'PUT',
              headers: this.getHeaders({
                'X-Expected-Version': String(this.draft.draft_version),
              }),
              body: JSON.stringify(this.draft),
            });
            if (retryResp.ok) {
              const retryData = await retryResp.json();
              const payload = retryData?.data || retryData;
              if (payload?.draft_version) {
                this.draft.draft_version = parseInt(payload.draft_version, 10);
                this.draft.expected_version = this.draft.draft_version;
              }
              this.hasChanges = false;
              this.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '');
              return;
            }
          }
        } catch (retryErr) {}

        this.setSaveStatus('conflict', window.ForumDesignerI18n?.status_conflict || '');
        if (window.Swal) {
          const result = await window.Swal.fire({
            icon: 'warning',
            title: window.ForumDesignerI18n?.conflict_title || 'Sürüm Çakışması',
            text: window.ForumDesignerI18n?.conflict_text || '',
            showCancelButton: true,
            confirmButtonText: window.ForumDesignerI18n?.conflict_resolve_btn || 'Çakışmayı Çöz ve Kaydet',
            cancelButtonText: window.ForumDesignerI18n?.cancel_btn || 'İptal',
          });
          if (result.isConfirmed) {
            await this.resolveConflict();
          }
        }
        return;
      }

      const res = await response.json();
      const payload = res?.data || res;
      if (payload && payload.draft_version) {
        this.draft.draft_version = parseInt(payload.draft_version, 10);
        this.draft.expected_version = this.draft.draft_version;
      }
      this.hasChanges = false;
      this.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '');
    } catch (e) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
    } finally {
      this.isSaving = false;
      if (this.pendingSave) {
        this.pendingSave = false;
        this.triggerAutoSave();
      }
    }
  }

  async resolveConflict() {
    try {
      const url = this.draftUrl();
      if (!url) return;
      const res = await fetch(url, { headers: this.getHeaders() }).then((r) => r.json()).catch(() => null);
      const payload = res?.data || res;
      if (payload && payload.draft_version) {
        this.draft.draft_version = parseInt(payload.draft_version, 10);
        this.draft.expected_version = this.draft.draft_version;
        await this.saveDraft();
      }
    } catch (e) {
      this.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '');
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
        headers: this.getHeaders(),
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
        headers: this.getHeaders(),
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

  initI18nOverlays() {
    this.removeI18nOverlays();
    const translatableEls = document.querySelectorAll('[data-i18n-key]');
    const editLabel = window.ForumDesignerI18n?.edit_translation || 'Çeviriyi Düzenle';

    translatableEls.forEach((el) => {
      const badge = document.createElement('button');
      badge.type = 'button';
      badge.className = 'i18n-edit-badge';
      badge.title = `${editLabel}: ${el.dataset.i18nKey}`;
      badge.innerHTML = '<i class="fa-solid fa-pen"></i>';
      badge.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        this.openTranslationEditor(el);
      });

      el.appendChild(badge);

      el.addEventListener('dblclick', (e) => {
        e.stopPropagation();
        this.openTranslationEditor(el);
      });
    });
  }

  removeI18nOverlays() {
    document.querySelectorAll('.i18n-edit-badge').forEach((b) => b.remove());
  }

  async openTranslationEditor(el) {
    const key = el.dataset.i18nKey;
    if (!key) return;

    let currentVal = '';
    const childNodes = Array.from(el.childNodes);
    for (const node of childNodes) {
      if (node.nodeType === 3) {
        currentVal += node.textContent;
      }
    }
    currentVal = currentVal.trim() || el.textContent.trim();

    if (!window.Swal) {
      return;
    }

    const { value: formValues, isConfirmed, isDenied } = await window.Swal.fire({
      title: window.ForumDesignerI18n?.edit_translation_title || 'Metin Çevirisini Düzenle',
      html: `
        <div class="text-left mb-2">
          <label class="text-xs text-text-muted font-mono block mb-1">${key}</label>
          <input id="swal-trans-input" class="swal2-input !m-0 !w-full text-sm" value="${this.escapeAttr(currentVal)}" placeholder="${this.escapeAttr(window.ForumDesignerI18n?.edit_translation_placeholder || '')}">
        </div>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: window.ForumDesignerI18n?.apply_props || 'Kaydet',
      cancelButtonText: window.ForumDesignerI18n?.cancel_btn || 'İptal',
      showDenyButton: true,
      denyButtonText: window.ForumDesignerI18n?.reset_translation || 'Varsayılana Sıfırla',
      preConfirm: () => {
        return document.getElementById('swal-trans-input')?.value;
      },
    });

    if (isDenied) {
      await this.deleteTranslationOverride(key, el);
    } else if (isConfirmed && typeof formValues === 'string') {
      await this.saveTranslationOverride(key, formValues.trim(), el);
    }
  }

  async saveTranslationOverride(key, value, el) {
    try {
      const locale = document.documentElement.lang || 'tr';
      const res = await fetch(this.translationsEndpoint, {
        method: 'POST',
        headers: this.getHeaders(),
        body: JSON.stringify({
          locale,
          translation_key: key,
          value_text: value,
          theme_name: this.theme,
        }),
      }).then((r) => r.json());

      if (res.error) {
        throw new Error(res.error);
      }

      if (el) {
        let replaced = false;
        for (const child of el.childNodes) {
          if (child.nodeType === 3 && child.textContent.trim() !== '') {
            child.textContent = ` ${value} `;
            replaced = true;
            break;
          }
        }
        if (!replaced) {
          const badge = el.querySelector('.i18n-edit-badge');
          el.textContent = value;
          if (badge) el.appendChild(badge);
        }
      }

      if (window.Swal) {
        window.Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: window.ForumDesignerI18n?.edit_translation_success || 'Çeviri başarıyla kaydedildi',
          showConfirmButton: false,
          timer: 2000,
        });
      }
    } catch (err) {
      if (window.Swal) {
        window.Swal.fire({
          icon: 'error',
          title: window.ForumDesignerI18n?.status_save_error || 'Hata',
          text: err.message || '',
        });
      }
    }
  }

  async deleteTranslationOverride(key, el) {
    try {
      const locale = document.documentElement.lang || 'tr';
      await fetch(this.translationsEndpoint, {
        method: 'DELETE',
        headers: this.getHeaders(),
        body: JSON.stringify({
          locale,
          translation_key: key,
          theme_name: this.theme,
        }),
      });

      if (window.Swal) {
        window.Swal.fire({
          icon: 'info',
          title: window.ForumDesignerI18n?.reset_translation || 'Sıfırlandı',
          text: window.ForumDesignerI18n?.publish_success_text || 'Sayfa yenileniyor...',
          timer: 1500,
          showConfirmButton: false,
        });
      }
      setTimeout(() => window.location.reload(), 1200);
    } catch (_) {}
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

  document.addEventListener('htmx:afterSwap', () => new LiveDesignerApp());
}
