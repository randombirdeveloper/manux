export class LiveDesignerCanvasSync {
  static syncCanvasFromDraft(draft, currentViewport) {
    if (!draft?.documents) return;
    const currentVp = currentViewport || 'desktop';
    const documents = Object.values(draft.documents).filter((documentData) => Array.isArray(documentData?.nodes));

    for (const node of draft.documents.shell?.nodes || []) {
      const secEl = document.querySelector(`[data-shell-section="${node.id}"], #${node.id}, [data-shell-section="${node.name || ''}"]`)
        || (node.id === 'shell-header' ? document.querySelector('#site-header') : (node.id === 'shell-footer' ? document.querySelector('#site-footer') : null));
      if (secEl && secEl.parentElement) {
        secEl.parentElement.appendChild(secEl);
      }
    }

    const traverse = (item, vpOverrides) => {
      if (!item) return;
      const el = document.querySelector(`[data-shell-widget="${item.id}"], [data-widget-id="${item.id}"], [data-node-id="${item.id}"], [data-builder-section="${item.id}"], [data-builder-col="${item.id}"]`);
      if (el) {
        const itemOverrides = vpOverrides[item.id] || {};
        const isVisible = itemOverrides.visible !== undefined ? itemOverrides.visible !== false : (item.props?.visible !== false);
        el.classList.toggle('builder-node--hidden', !isVisible);
        if (!isVisible) el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || '';
        else delete el.dataset.hiddenHint;
        const visIcon = el.querySelector('.builder-toolbar-btn--toggle-visibility i');
        if (visIcon) {
          visIcon.className = `fa-solid ${isVisible ? 'fa-eye' : 'fa-eye-slash'}`;
        }
      }
      if (Array.isArray(item.children)) {
        const containerEl = document.querySelector(`[data-shell-container="${item.id}"], [data-builder-col="${item.id}"], #${item.id}`);
        if (containerEl) {
          for (const child of item.children) {
            const childEl = containerEl.querySelector(`[data-shell-widget="${child.id}"], [data-widget-id="${child.id}"], [data-node-id="${child.id}"]`);
            if (childEl) containerEl.appendChild(childEl);
          }
        }
        item.children.forEach((child) => traverse(child, vpOverrides));
      }
    };
    documents.forEach((documentData) => {
      const vpOverrides = documentData.responsive_overrides?.[currentVp] || {};
      documentData.nodes.forEach((node) => traverse(node, vpOverrides));
    });
  }

  static updateCanvasWidgetPreview(node, inspector) {
    if (!node) return;
    const canvasEl = document.querySelector(`[data-shell-widget="${node.id}"], [data-widget-id="${node.id}"]`);
    if (!canvasEl) return;
    const existingToolbar = canvasEl.querySelector(':scope > .builder-element-toolbar');
    const existingDragHandle = canvasEl.querySelector(':scope > .builder-drag-handle');
    const newHtml = inspector.renderWidgetPreviewHtml(node);
    canvasEl.innerHTML = newHtml;
    if (existingToolbar) canvasEl.insertAdjacentElement('afterbegin', existingToolbar);
    else canvasEl.insertAdjacentHTML('afterbegin', inspector.buildElementToolbarHtml(node));
    if (existingDragHandle && !canvasEl.querySelector(':scope > .builder-drag-handle')) {
      canvasEl.insertAdjacentElement('afterbegin', existingDragHandle);
    }
  }
}
