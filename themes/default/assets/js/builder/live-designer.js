import { SortableAdapter } from './sortable-adapter.js'
import { CommandManager } from './command-manager.js'
import { DesignerApiClient } from './DesignerApiClient.js'
import { DesignerTreeRenderer } from './DesignerTreeRenderer.js'
import { DesignerCategoryTreeRenderer } from './DesignerCategoryTreeRenderer.js'
import { DesignerCatalogRenderer } from './DesignerCatalogRenderer.js'
import { DesignerInspector } from './DesignerInspector.js'
import { DesignerCanvasManager } from './DesignerCanvasManager.js'
import { DesignerStateManager } from './DesignerStateManager.js'
import { DesignerTranslationManager } from './DesignerTranslationManager.js'
import { DesignerPublishWorkflow } from './DesignerPublishWorkflow.js'
import { DesignerQuickPicker } from './DesignerQuickPicker.js'
import { DesignerCategoryManager } from './DesignerCategoryManager.js'
import { DesignerDockAndViewport } from './DesignerDockAndViewport.js'
import { LiveDesignerCanvasSync } from './LiveDesignerCanvasSync.js'
import { LiveDesignerEventBindings } from './LiveDesignerEventBindings.js'
import { LiveDesignerCanvasHandler } from './LiveDesignerCanvasHandler.js'

export class LiveDesignerApp {
  constructor() {
    this.panel = document.querySelector('#live-designer-panel')
    this.toggleBtn = document.querySelector('#live-designer-toggle')
    if (!this.panel || !this.toggleBtn) return
    if (this.panel.dataset.designerBound === 'true' && window.liveDesignerApp) {
      return window.liveDesignerApp
    }
    this.panel.dataset.designerBound = 'true'

    this.tenantId = this.panel.dataset.tenantId || 'default'
    this.theme = this.panel.dataset.theme || 'default'
    this.canPublish = this.panel.dataset.canPublish === 'true'
    this.canCategory = this.panel.dataset.canCategory === 'true'
    this.isOpen = false
    this.draft = null
    this.catalog = []
    this.commandManager = new CommandManager({ maxHistory: 100 })

    this.sortableAdapter = new SortableAdapter({
      onMove: (moveData) => this.canvasHandler.handleNodeMove(moveData),
      canDrop: () => true,
    })

    this.csrfToken = this.panel?.dataset?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || ''
    if (this.panel?.dataset?.i18n) {
      try {
        window.ForumDesignerI18n = Object.assign({}, window.ForumDesignerI18n || {}, JSON.parse(this.panel.dataset.i18n))
      } catch (_) {}
    }

    this.apiClient = new DesignerApiClient({
      csrfToken: this.csrfToken,
      catalogEndpoint: this.panel?.dataset?.catalogUrl || window.__appConfig?.api?.designCatalog || '',
      draftsEndpoint: this.panel?.dataset?.draftsUrl || window.__appConfig?.api?.designDrafts || '',
      categoriesEndpoint: this.panel?.dataset?.categoriesUrl || window.__appConfig?.api?.categories || '',
      translationsEndpoint: this.panel?.dataset?.translationsUrl || window.__appConfig?.api?.translationsOverrides || '',
      previewFragmentEndpoint: this.panel?.dataset?.previewFragmentUrl || window.__appConfig?.api?.previewFragment || '',
    })

    this.treeRenderer = new DesignerTreeRenderer(this.sortableAdapter)
    this.categoryTreeRenderer = new DesignerCategoryTreeRenderer(this.sortableAdapter)
    this.catalogRenderer = new DesignerCatalogRenderer(this.sortableAdapter)
    this.inspector = new DesignerInspector({ treeRenderer: this.treeRenderer, catalogRenderer: this.catalogRenderer })
    this.canvasManager = new DesignerCanvasManager({ sortableAdapter: this.sortableAdapter, apiClient: this.apiClient })
    this.stateManager = new DesignerStateManager({ maxHistory: 100 })
    this.translationManager = new DesignerTranslationManager(this.apiClient, this.theme)
    this.publishWorkflow = new DesignerPublishWorkflow(this.apiClient, this.panel, this.canPublish)
    this.dockAndViewport = new DesignerDockAndViewport(this.panel, {
      onViewportChange: () => this.onViewportChanged(),
    })
    this.categoryManager = new DesignerCategoryManager(this.apiClient, this.categoryTreeRenderer, this.panel)
    this.canvasHandler = new LiveDesignerCanvasHandler(this)
    this.quickPicker = new DesignerQuickPicker({
      catalog: this.catalog,
      onAddComponent: (name, col) => this.addComponentToColumn(name, col),
      onSwitchTab: (tab) => this.switchTab(tab),
    })

    this.init()
  }

  get dockPosition() { return this.dockAndViewport.dockPosition }
  set dockPosition(v) { this.dockAndViewport.dockPosition = v }
  get currentViewport() { return this.dockAndViewport.currentViewport }
  set currentViewport(v) { this.dockAndViewport.currentViewport = v }
  get activeTab() { return this.dockAndViewport.activeTab }
  set activeTab(v) { this.dockAndViewport.activeTab = v }
  get hasChanges() { return this.publishWorkflow.hasChanges }
  set hasChanges(v) { this.publishWorkflow.hasChanges = v }
  get selectedNodeId() { return this.stateManager.selectedNodeId }
  set selectedNodeId(v) { this.stateManager.selectedNodeId = v }
  get selectedScope() { return this.stateManager.selectedScope }
  set selectedScope(v) { this.stateManager.selectedScope = v }
  get canvasSortables() { return this.canvasManager.canvasSortables }

  init() {
    LiveDesignerEventBindings.bindEvents(this)
    this.dockAndViewport.applyDockPosition(this.isOpen)
    window.liveDesignerApp = this
  }

  findNodeById(list, id) { return this.stateManager.findNodeById(list, id) }
  findNode(nodeId, scope = null) { return this.stateManager.findNode(this.draft, nodeId, scope) }
  getHeaders() { return this.apiClient.getHeaders() }
  toggleDock() { this.dockAndViewport.toggleDock(this.isOpen) }
  setDockPosition(pos) { this.dockAndViewport.setDockPosition(pos, this.isOpen) }
  applyDockPosition() { this.dockAndViewport.applyDockPosition(this.isOpen) }
  setViewport(vp) { this.dockAndViewport.setViewport(vp) }
  switchTab(t) { this.dockAndViewport.switchTab(t) }

  onViewportChanged() {
    if (this.selectedNodeId) {
      const { node } = this.stateManager.findNode(this.draft, this.selectedNodeId, this.selectedScope)
      if (node) this.renderPropertyEditor(node)
    }
    this.syncCanvasFromDraft()
  }

  async toggle() { if (this.isOpen) this.close(); else await this.open() }

  async open() {
    if (!document.querySelector('link[data-live-designer-style]')) {
      const link = document.createElement('link')
      link.rel = 'stylesheet'
      link.setAttribute('data-live-designer-style', 'true')
      link.href = this.panel?.dataset?.styleUrl || '/themes/default/assets/css/live-designer.css'
      document.head.appendChild(link)
    }
    this.isOpen = true
    this.panel.classList.remove('hidden')
    this.toggleBtn.setAttribute('aria-expanded', 'true')
    document.body.classList.add('live-designer-open')
    this.applyDockPosition()
    const themePanel = document.querySelector('#theme-customizer-panel')
    if (themePanel && !themePanel.classList.contains('hidden')) {
      themePanel.querySelector('[data-theme-customizer-close]')?.click()
    }
    if (!this.draft) await this.loadInitialData()
    this.injectCanvasDragHandles()
    await this.initCanvasSortables()
    this.translationManager.initI18nOverlays()
  }

  close() {
    this.isOpen = false
    this.canvasManager.destroyCanvasSortables()
    this.canvasManager.removeCanvasDragHandles()
    this.translationManager.removeI18nOverlays()
    this.clearSelection()
    this.panel.classList.add('hidden')
    this.toggleBtn.setAttribute('aria-expanded', 'false')
    document.body.classList.remove('live-designer-open', 'designer-dock-right')
    document.body.style.paddingLeft = ''
    document.body.style.paddingRight = ''
    document.body.style.paddingBottom = ''
    this.setViewport('desktop')
  }

  async loadInitialData() {
    try {
      this.publishWorkflow.setSaveStatus('loading', window.ForumDesignerI18n?.status_loading || '')
      const { catalog, rawCategories, draft } = await this.apiClient.fetchInitialData(this.tenantId, this.theme)
      this.catalog = catalog
      this.rawCategories = rawCategories
      this.draft = draft
      this.quickPicker.setCatalog(catalog)
      this.renderTree()
      this.renderCatalog()
      if (this.canCategory) this.categoryManager.renderCategories()
      this.publishWorkflow.setSaveStatus('saved', window.ForumDesignerI18n?.status_saved || '')
    } catch (_) {
      this.publishWorkflow.setSaveStatus('error', window.ForumDesignerI18n?.status_save_error || '')
    }
  }

  renderTree() {
    const treeContainer = this.panel.querySelector('#designer-tree-container')
    if (!treeContainer) return
    const documents = this.draft?.documents || {}
    const scopes = Object.keys(documents).filter((scope) => Array.isArray(documents[scope]?.nodes))
    if (!documents[this.selectedScope] && scopes.length > 0) this.selectedScope = scopes[0]
    treeContainer.replaceChildren()

    if (scopes.length > 1) {
      const scopeBar = document.createElement('div')
      scopeBar.className = 'designer-scope-switcher flex gap-1 mb-2 overflow-x-auto'
      scopes.forEach((scope) => {
        const button = document.createElement('button')
        button.type = 'button'
        button.className = `btn btn--xs ${scope === this.selectedScope ? 'btn--primary' : 'btn--ghost'}`
        button.dataset.designerScope = scope
        const documentData = documents[scope]
        const prefix = scope === 'shell' ? (window.ForumDesignerI18n?.scope_shell || '') : (window.ForumDesignerI18n?.scope_page || '')
        button.textContent = scope === 'shell' ? prefix : `${prefix}: ${documentData.scope_key || scope}`
        button.addEventListener('click', () => this.selectScope(scope))
        scopeBar.appendChild(button)
      })
      treeContainer.appendChild(scopeBar)
    }

    const treeRoot = document.createElement('div')
    treeRoot.className = 'designer-scope-tree'
    treeContainer.appendChild(treeRoot)
    this.treeRenderer.renderTree(treeRoot, documents[this.selectedScope]?.nodes, this.selectedNodeId, {
      onSelect: (id) => this.selectNode(id),
      onToggleVisibility: (id) => this.toggleNodeVisibility(id),
    })
  }

  selectScope(scope) {
    if (!this.draft?.documents?.[scope]) return
    this.clearSelection()
    this.selectedScope = scope
    this.renderTree()
    this.renderPropertyEditor(null)
  }

  renderCatalog() {
    this.catalogRenderer.renderCatalog(this.panel.querySelector('#designer-catalog-list'), this.catalog, {
      onAddComponent: (name) => this.addComponentToColumn(name),
    })
  }

  async renderCategories() { if (this.canCategory) return this.categoryManager.renderCategories() }
  openComponentPicker(col) { this.quickPicker.openComponentPicker(col) }
  addComponentToColumn(compName, targetCol = null) { this.canvasHandler.addComponentToColumn(compName, targetCol) }
  handleNodeMove(moveData) { this.canvasHandler.handleNodeMove(moveData) }
  handleCategoryMove(moveData) { return this.categoryManager.handleCategoryMove(moveData) }
  handleCanvasSectionMove(e) { return this.canvasHandler.handleCanvasSectionMove(e) }
  handleCanvasInnerSectionMove(e) { return this.canvasHandler.handleCanvasInnerSectionMove(e) }
  handleStatsItemMove(e) { return this.canvasHandler.handleStatsItemMove(e) }
  handleCanvasCategoryMove(e) { return this.categoryManager.handleCanvasCategoryMove(e) }
  handleCatalogDrop(e) { return this.canvasHandler.handleCatalogDrop(e) }
  handleCanvasWidgetMove(e) { return this.canvasHandler.handleCanvasWidgetMove(e) }
  handleCanvasHeaderItemMove(e) { return this.canvasHandler.handleCanvasHeaderItemMove(e) }
  handleCanvasFooterColMove(e) { return this.canvasHandler.handleCanvasFooterColMove(e) }
  handleCanvasFooterInnerMove(e) { return this.canvasHandler.handleCanvasFooterInnerMove(e) }
  handleCanvasFooterLinkMove(e) { return this.canvasHandler.handleCanvasFooterLinkMove(e) }
  handleSidebarSectionMove(e) { return this.canvasHandler.handleSidebarSectionMove(e) }
  handleSidebarNavMove(e) { return this.canvasHandler.handleSidebarNavMove(e) }
  handleCanvasHeaderNavMove(e) { return this.canvasHandler.handleCanvasHeaderNavMove(e) }
  handleCanvasListItemMove(e) { return this.canvasHandler.handleCanvasListItemMove(e) }
  triggerAutoSave() { this.publishWorkflow.triggerAutoSave(this.draft) }
  async saveDraft() { return this.publishWorkflow.saveDraft(this.draft) }
  async publish() { return this.publishWorkflow.publish(this.draft) }
  async preview() { return this.publishWorkflow.preview(this.draft, (d) => this.saveDraft(d)) }
  setSaveStatus(status, text) { this.publishWorkflow.setSaveStatus(status, text) }
  hasUnsavedChanges() { return this.publishWorkflow.hasChanges }

  async initCanvasSortables() {
    await this.canvasManager.initCanvasSortables({
      onSectionMove: () => this.canvasHandler.handleCanvasSectionMove(),
      onInnerSectionMove: () => this.canvasHandler.handleCanvasInnerSectionMove(),
      onStatsItemMove: (e) => this.canvasHandler.handleStatsItemMove(e),
      onCanvasCategoryMove: (e) => this.categoryManager.handleCanvasCategoryMove(e),
      onCatalogDrop: (e) => this.canvasHandler.handleCatalogDrop(e),
      onCanvasWidgetMove: (e) => this.canvasHandler.handleCanvasWidgetMove(e),
      onHeaderItemMove: (e) => this.canvasHandler.handleCanvasHeaderItemMove(e),
      onFooterColMove: (e) => this.canvasHandler.handleCanvasFooterColMove(e),
      onFooterInnerMove: (e) => this.canvasHandler.handleCanvasFooterInnerMove(e),
      onFooterLinkMove: (e) => this.canvasHandler.handleCanvasFooterLinkMove(e),
      onSidebarSectionMove: (e) => this.canvasHandler.handleSidebarSectionMove(e),
      onSidebarNavMove: (e) => this.canvasHandler.handleSidebarNavMove(e),
      onHeaderNavMove: (e) => this.canvasHandler.handleCanvasHeaderNavMove(e),
      onListItemMove: (e) => this.canvasHandler.handleCanvasListItemMove(e),
    })
  }

  injectCanvasDragHandles() {
    this.canvasManager.injectCanvasDragHandles({
      findNode: (id) => this.stateManager.findNode(this.draft, id),
      buildToolbar: (node) => this.inspector.buildElementToolbarHtml(node),
      onOpenPicker: (col) => this.openComponentPicker(col),
    })
  }

  syncCanvasFromDraft() { LiveDesignerCanvasSync.syncCanvasFromDraft(this.draft, this.currentViewport) }

  selectNode(nodeId, scope = null) {
    this.clearSelection()
    this.selectedNodeId = nodeId
    this.selectedScope = scope || 'shell'
    this.panel?.querySelectorAll('.designer-tree-node').forEach((el) => el.classList.toggle('selected', el.dataset.nodeId === nodeId))
    const canvasEl = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`)
    if (canvasEl) {
      canvasEl.classList.add('builder-node--selected', 'designer-selected')
      if (typeof canvasEl.scrollIntoView === 'function') {
        canvasEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
      }
    }
    const { node } = this.stateManager.findNode(this.draft, nodeId, this.selectedScope)
    if (node) this.renderPropertyEditor(node)
  }

  clearSelection() {
    this.selectedNodeId = null
    this.panel?.querySelectorAll('.designer-tree-node.selected').forEach((el) => el.classList.remove('selected'))
    document.querySelectorAll('.builder-node--selected, .designer-selected').forEach((el) => el.classList.remove('builder-node--selected', 'designer-selected'))
  }

  renderPropertyEditor(node) {
    this.inspector.renderPropertyEditor(this.panel.querySelector('#designer-properties-container'), node, {
      allWidgets: this.stateManager.getAllDraftWidgets(this.draft),
      catalog: this.catalog,
      draft: this.draft,
      selectedScope: this.selectedScope,
      currentViewport: this.currentViewport,
    }, {
      onSelectNode: (id) => this.selectNode(id),
      onUpdateProp: (id, key, val) => this.updateNodeProp(id, key, val),
      onRefresh: (n) => { this.renderPropertyEditor(n); this.updateCanvasWidgetPreview(n); this.triggerAutoSave() },
      onListItemChange: (n) => { this.updateCanvasWidgetPreview(n); this.triggerAutoSave() },
      onResetOverride: (n) => {
        const activeDocument = this.draft?.documents?.[this.selectedScope]
        if (activeDocument?.responsive_overrides?.[this.currentViewport]?.[n.id]) {
          delete activeDocument.responsive_overrides[this.currentViewport][n.id]
          this.renderPropertyEditor(n)
          this.syncCanvasFromDraft()
          this.triggerAutoSave()
        }
      },
      onDeleteNode: (id) => this.deleteNode(id),
    })
  }

  updateNodeProp(nodeId, propKey, value) {
    const node = this.stateManager.updateNodeProp(this.draft, nodeId, propKey, value, this.currentViewport)
    if (!node) return
    this.updateCanvasWidgetPreview(node)
    this.syncCanvasFromDraft()
    this.triggerAutoSave()
  }

  updateCanvasWidgetPreview(node) { LiveDesignerCanvasSync.updateCanvasWidgetPreview(node, this.inspector) }

  toggleNodeVisibility(nodeId) {
    const node = this.stateManager.toggleNodeVisibility(this.draft, nodeId, this.commandManager)
    if (!node) return
    this.renderTree()
    this.triggerAutoSave()
  }

  async confirmAndDeleteNode(nodeId) {
    const ok = await this.stateManager.confirmAndDeleteNode(this.draft, nodeId, this.commandManager, this.treeRenderer)
    if (!ok) return
    this.renderTree()
    this.renderPropertyEditor(null)
    this.triggerAutoSave()
  }

  async deleteNode(nodeId) { return this.confirmAndDeleteNode(nodeId) }

  recordHistory() {
    this.stateManager.recordHistory(this.draft)
    this.stateManager.updateUndoRedoButtons(this.panel, this.commandManager)
  }

  undo() {
    const res = this.stateManager.undo(this.commandManager, this.draft)
    if (!res.success) return
    this.draft = res.draft
    this.renderTree()
    this.syncCanvasFromDraft()
    this.stateManager.updateUndoRedoButtons(this.panel, this.commandManager)
    this.triggerAutoSave()
  }

  redo() {
    const res = this.stateManager.redo(this.commandManager, this.draft)
    if (!res.success) return
    this.draft = res.draft
    this.renderTree()
    this.syncCanvasFromDraft()
    this.stateManager.updateUndoRedoButtons(this.panel, this.commandManager)
    this.triggerAutoSave()
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new LiveDesignerApp())
  } else {
    new LiveDesignerApp()
  }
  document.addEventListener('htmx:after:swap', () => new LiveDesignerApp())
}
