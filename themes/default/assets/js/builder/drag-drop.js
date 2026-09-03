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

    this.draggedItem = {
      type: item.dataset.dragType,
      component: item.dataset.componentName || null,
      id: item.dataset.nodeId || null,
    };

    e.dataTransfer.effectAllowed = 'copyMove';
    e.dataTransfer.setData('text/plain', JSON.stringify(this.draggedItem));
    item.classList.add('is-dragging');
  }

  onDragOver(e) {
    const dropZone = e.target.closest('.builder-column, .builder-row, .builder-section');
    if (!dropZone) return;

    e.preventDefault();
    e.dataTransfer.dropEffect = 'copy';
    dropZone.classList.add('drop-target-active');
  }

  onDrop(e) {
    const dropZone = e.target.closest('.builder-column, .builder-row, .builder-section');
    if (!dropZone) return;

    e.preventDefault();
    dropZone.classList.remove('drop-target-active');

    try {
      const data = JSON.parse(e.dataTransfer.getData('text/plain'));
      if (data.component) {
        this.app.addWidgetToColumn(dropZone.dataset.nodeId, data.component);
      }
    } catch (err) {
      console.error(err);
    }
  }

  onDragEnd(e) {
    document.querySelectorAll('.is-dragging, .drop-target-active').forEach(el => {
      el.classList.remove('is-dragging', 'drop-target-active');
    });
    this.draggedItem = null;
  }
}
