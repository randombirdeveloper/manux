import { MoveNodeCommand } from './command-manager.js'
import { DesignerCanvasOperations } from './DesignerCanvasOperations.js'
import { DesignerQuickPicker } from './DesignerQuickPicker.js'

export class LiveDesignerCanvasHandler {
  constructor(app) {
    this.app = app
  }

  get draft() { return this.app.draft }
  get catalog() { return this.app.catalog }
  get commandManager() { return this.app.commandManager }

  handleSidebarSectionMove(evt) {
    DesignerCanvasOperations.handleSidebarSectionMove(evt?.to || evt?.target || document.querySelector('#sidebar-nav'), this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleCanvasFooterLinkMove(evt) {
    DesignerCanvasOperations.handleCanvasFooterLinkMove(evt?.to || evt?.target, this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleSidebarNavMove(evt) {
    DesignerCanvasOperations.handleSidebarNavMove(evt?.to || evt?.target, this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleCanvasSectionMove() {
    const sections = Array.from((document.querySelector('.layout-sidebar__content') || document.body).querySelectorAll('[data-shell-section], [data-builder-section]')).map((el) => el.dataset.shellSection || el.dataset.builderSection)
    this.app.stateManager.reorderNodesBySectionKeys(this.draft, sections)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.renderTree()
    this.app.triggerAutoSave()
  }

  handleCanvasInnerSectionMove() {
    DesignerCanvasOperations.handleCanvasInnerSectionMove(document.querySelector('.site-main, [data-shell-section="shell-main"]') || document.querySelector('#main-content'), this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.renderTree()
    this.app.triggerAutoSave()
  }

  handleStatsItemMove(evt) {
    DesignerCanvasOperations.handleStatsItemMove(evt?.to || evt?.target || document.querySelector('.statistics-grid'), this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleCanvasWidgetMove(evt) {
    if (DesignerCanvasOperations.handleCanvasWidgetMove(evt, this.draft)) {
      this.app.hasChanges = true
      this.app.recordHistory()
      this.app.renderTree()
      this.app.triggerAutoSave()
    }
  }

  handleCatalogDrop(evt) {
    const droppedEl = evt?.item
    const toCol = evt?.to
    if (!droppedEl || !toCol) return
    const compName = droppedEl.dataset.componentName || ''
    if (!compName) return
    const targetColId = toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.id
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0
    const newNode = DesignerQuickPicker.createNewNode(compName, this.catalog)
    const nodes = this.draft?.documents?.[this.app.selectedScope]?.nodes || []
    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || []
          item.children.splice(newIndex, 0, newNode)
          return true
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) return true
      }
      return false
    }
    insertIntoCol(nodes, targetColId)
    const wrapper = document.createElement('div')
    wrapper.className = 'builder-widget-wrapper'
    wrapper.dataset.shellWidget = newNode.id
    wrapper.dataset.widgetId = newNode.id
    wrapper.dataset.component = compName
    wrapper.innerHTML = this.app.inspector.renderWidgetPreviewHtml(newNode)
    droppedEl.replaceWith(wrapper)
    this.app.injectCanvasDragHandles()
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.renderTree()
    this.app.selectNode(newNode.id)
    this.app.triggerAutoSave()
  }

  addComponentToColumn(compName, targetCol = null) {
    let col = targetCol
    if (!col) {
      col = document.querySelector('[data-shell-container="main-content"], [data-builder-col="main-col"], [data-shell-container], [data-builder-col], .builder-column')
    }
    if (!col) return
    const targetColId = col.dataset.shellContainer || col.dataset.builderCol || col.id || 'main-content'
    const newNode = DesignerQuickPicker.createNewNode(compName, this.catalog)
    const nodes = this.draft?.documents?.[this.app.selectedScope]?.nodes || []
    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || []
          item.children.push(newNode)
          return true
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) return true
      }
      return false
    }
    if (!insertIntoCol(nodes, targetColId) && nodes.length > 0) {
      if (Array.isArray(nodes[0].children)) nodes[0].children.push(newNode)
      else nodes.push(newNode)
    }
    const wrapper = document.createElement('div')
    wrapper.className = 'builder-widget-wrapper'
    wrapper.dataset.shellWidget = newNode.id
    wrapper.dataset.widgetId = newNode.id
    wrapper.dataset.component = compName
    wrapper.innerHTML = this.app.inspector.renderWidgetPreviewHtml(newNode)
    const addZone = col.querySelector('.builder-add-component-zone')
    if (addZone) col.insertBefore(wrapper, addZone)
    else col.appendChild(wrapper)
    this.app.injectCanvasDragHandles()
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.renderTree()
    this.app.selectNode(newNode.id)
    this.app.triggerAutoSave()
  }

  handleCanvasHeaderItemMove(evt) {
    DesignerCanvasOperations.handleCanvasHeaderItemMove(evt?.to || evt?.target || document.querySelector('.site-header__inner'), this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.renderTree()
    this.app.triggerAutoSave()
  }

  handleCanvasFooterInnerMove(evt) {
    if (!evt?.to && !evt?.target) return
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleCanvasFooterColMove(evt) {
    const grid = evt?.to || evt?.target || document.querySelector('.site-footer__grid')
    DesignerCanvasOperations.handleCanvasFooterColMove(grid, this.draft)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleNodeMove(moveData) {
    const nodes = this.draft?.documents?.[this.app.selectedScope]?.nodes
    if (!moveData || !Array.isArray(nodes)) return
    const rawTarget = moveData.targetParentId !== undefined ? moveData.targetParentId : (moveData.newParentId !== undefined ? moveData.newParentId : (moveData.toParentId !== undefined ? moveData.toParentId : null))
    const targetParentId = (rawTarget === 'root' || rawTarget === null) ? null : rawTarget
    const targetIndex = typeof moveData.targetIndex === 'number' ? moveData.targetIndex : (typeof moveData.newIndex === 'number' ? moveData.newIndex : 0)
    const cmd = new MoveNodeCommand(nodes, moveData.nodeId, targetParentId, targetIndex)
    const ok = this.commandManager.execute(cmd)
    if (ok) {
      this.app.hasChanges = true
      this.app.recordHistory()
      this.app.renderTree()
      this.app.syncCanvasFromDraft()
      this.app.triggerAutoSave()
    }
  }

  handleCanvasHeaderNavMove(evt) {
    DesignerCanvasOperations.handleCanvasHeaderNavMove(evt?.to || evt?.target || document.querySelector('.site-header__nav, .navbar.site-header__nav'), this.draft, this.commandManager)
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }

  handleCanvasListItemMove(evt) {
    DesignerCanvasOperations.handleCanvasListItemMove(evt?.to || evt?.target, this.draft, this.commandManager, (id) => this.app.stateManager.findNode(this.draft, id))
    this.app.hasChanges = true
    this.app.recordHistory()
    this.app.triggerAutoSave()
  }
}
