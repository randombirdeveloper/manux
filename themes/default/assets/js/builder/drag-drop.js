export class DragDropEngine {
  constructor(builderApp) {
    this.app = builderApp;
    this.draggedItem = null;
    this.init();
  }

  init() {
    this.handlers = {
      dragstart: (e) => this.onDragStart(e),
      dragover: (e) => this.onDragOver(e),
      drop: (e) => this.onDrop(e),
      dragend: (e) => this.onDragEnd(e),
    };
    document.addEventListener('dragstart', this.handlers.dragstart);
    document.addEventListener('dragover', this.handlers.dragover);
    document.addEventListener('drop', this.handlers.drop);
    document.addEventListener('dragend', this.handlers.dragend);
  }

  destroy() {
    if (!this.handlers) return;
    document.removeEventListener('dragstart', this.handlers.dragstart);
    document.removeEventListener('dragover', this.handlers.dragover);
    document.removeEventListener('drop', this.handlers.drop);
    document.removeEventListener('dragend', this.handlers.dragend);
    this.handlers = null;
  }

  onDragStart(e) {
    const item = e.target.closest('[draggable="true"]');
    if (!item) return;

    const inferredType = item.dataset.dragType
      || (item.dataset.widgetId ? 'widget' : (item.dataset.builderSection ? 'section' : 'component'));

    this.draggedItem = {
      type: inferredType,
      component: item.dataset.componentName || item.dataset.component || null,
      id: item.dataset.nodeId || item.dataset.widgetId || item.dataset.builderSection || null,
    };

    if (e.dataTransfer) {
      e.dataTransfer.effectAllowed = 'copyMove';
      e.dataTransfer.setData('text/plain', JSON.stringify(this.draggedItem));
    }
    item.classList.add('is-dragging');
  }

  onDragOver(e) {
    const dropZone = e.target.closest('.builder-widget-wrapper, .builder-column, .builder-row, .builder-section, #canvas-sections, #builder-canvas');
    if (!dropZone) return;

    e.preventDefault();
    if (e.dataTransfer) {
      e.dataTransfer.dropEffect = this.draggedItem?.type === 'component' ? 'copy' : 'move';
    }
    dropZone.classList.add('drop-target-active');
  }

  onDrop(e) {
    const dropZone = e.target.closest('.builder-widget-wrapper, .builder-column, .builder-row, .builder-section, #canvas-sections, #builder-canvas');
    if (!dropZone) return;

    e.preventDefault();
    dropZone.classList.remove('drop-target-active');

    try {
      const raw = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
      const data = raw ? JSON.parse(raw) : this.draggedItem;
      if (!data) return;

      const colEl = e.target.closest('.builder-column');
      const widgetEl = e.target.closest('.builder-widget-wrapper');
      const sectionEl = e.target.closest('.builder-section');

      const columnId = colEl?.dataset?.nodeId
        || colEl?.dataset?.builderCol
        || colEl?.dataset?.shellContainer
        || dropZone.dataset.nodeId
        || dropZone.dataset.builderCol
        || null;
      const beforeWidgetId = widgetEl?.dataset?.widgetId || null;
      const beforeSectionId = sectionEl?.dataset?.builderSection || null;

      if (data.type === 'widget' && data.id && typeof this.app.moveWidget === 'function') {
        this.app.moveWidget(data.id, columnId, beforeWidgetId);
      } else if (data.type === 'section' && data.id && typeof this.app.moveSection === 'function') {
        this.app.moveSection(data.id, beforeSectionId);
      } else if (data.component) {
        this.app.addWidgetToColumn(columnId, data.component, beforeWidgetId);
      }
    } catch (err) {
      console.error(err);
    }
  }

  onDragEnd() {
    document.querySelectorAll('.is-dragging, .drop-target-active').forEach(el => {
      el.classList.remove('is-dragging', 'drop-target-active');
    });
    this.draggedItem = null;
  }
}
