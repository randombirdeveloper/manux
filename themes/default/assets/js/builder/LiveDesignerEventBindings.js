export class LiveDesignerEventBindings {
  static bindEvents(app) {
    app.toggleBtn?.addEventListener('click', () => app.toggle());
    app.panel?.querySelector('#btn-designer-dock, [data-live-designer-dock]')?.addEventListener('click', () => app.toggleDock());
    app.panel?.querySelector('[data-live-designer-close]')?.addEventListener('click', () => app.close());
    app.panel?.querySelectorAll('.viewport-btn').forEach((btn) => btn.addEventListener('click', (e) => app.setViewport(e.currentTarget.dataset.viewport)));
    app.panel?.querySelector('#btn-designer-undo')?.addEventListener('click', () => app.undo());
    app.panel?.querySelector('#btn-designer-redo')?.addEventListener('click', () => app.redo());
    app.panel?.querySelectorAll('.designer-tab-btn').forEach((btn) => btn.addEventListener('click', (e) => app.switchTab(e.currentTarget.dataset.tab)));
    app.panel?.querySelector('#btn-tree-add-component')?.addEventListener('click', () => {
      app.switchTab('catalog');
      app.panel?.querySelector('#designer-catalog-search')?.focus();
    });
    app.panel?.querySelector('#btn-designer-publish')?.addEventListener('click', () => app.publish());
    app.panel?.querySelector('#btn-designer-preview')?.addEventListener('click', () => app.preview());
    document.addEventListener('keydown', (e) => {
      if (!app.isOpen) return;
      if (e.key === 'Escape') app.close();
      else if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.shiftKey) { e.preventDefault(); app.undo(); }
      else if ((e.ctrlKey || e.metaKey) && (e.key === 'y' || (e.key === 'z' && e.shiftKey))) { e.preventDefault(); app.redo(); }
    });
    app.panel?.querySelector('#designer-tree-search')?.addEventListener('input', (e) => app.treeRenderer.filterTreeNodes(e.target.value.toLowerCase().trim(), app.panel));
    app.panel?.querySelector('#designer-catalog-search')?.addEventListener('input', (e) => app.catalogRenderer.filterCatalogItems(e.target.value.toLowerCase().trim(), app.panel));
    document.addEventListener('click', (e) => LiveDesignerEventBindings.handleDocumentClick(e, app));
  }

  static handleDocumentClick(e, app) {
    if (!app.isOpen) return;
    if (e.target.closest('#live-designer-panel') || e.target.closest('.live-preview-banner') || e.target.closest('.swal2-container')) {
      const b = e.target.closest('[data-breadcrumb-node-id]');
      if (b?.dataset?.breadcrumbNodeId) app.selectNode(b.dataset.breadcrumbNodeId);
      return;
    }
    const link = e.target.closest('a');
    if (link) e.preventDefault();
    const toolbarBtn = e.target.closest('.builder-toolbar-btn');
    if (toolbarBtn) {
      e.stopPropagation();
      e.preventDefault();
      const action = toolbarBtn.dataset.action;
      const nodeId = toolbarBtn.closest('.builder-element-toolbar')?.dataset?.toolbarNodeId;
      if (nodeId) {
        if (action === 'toggle-visibility') app.toggleNodeVisibility(nodeId);
        else if (action === 'delete-node') app.confirmAndDeleteNode(nodeId);
      }
      return;
    }
    const sel = e.target.closest('.builder-widget-wrapper, [data-shell-widget], [data-node-id], [data-builder-section], [data-builder-col]');
    if (sel) {
      const wId = sel.dataset.shellWidget || sel.dataset.widgetId || sel.dataset.nodeId || sel.dataset.builderSection || sel.dataset.builderCol || sel.id;
      if (wId) {
        app.switchTab('properties');
        app.selectNode(wId, sel.dataset.scope || null);
      }
    }
  }
}
