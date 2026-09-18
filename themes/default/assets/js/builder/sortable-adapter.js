
export class SortableAdapter {
  constructor(options = {}) {
    this.options = options;
    this.instances = [];
    this.SortableClass = null;
    this.onMoveCallback = options.onMove || null;
    this.canDropCallback = options.canDrop || null;
  }

  async loadSortable() {
    if (!this.SortableClass) {
      const module = await import('sortablejs');
      this.SortableClass = module.default || module;
    }
    return this.SortableClass;
  }

  async makeSortable(containerEl, groupName = 'designer-tree', customOpts = {}) {
    if (!containerEl) return null;

    const Sortable = await this.loadSortable();
    const isReducedMotion = typeof window !== 'undefined' &&
      typeof window.matchMedia === 'function' &&
      Boolean(window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    const defaultOpts = {
      group: {
        name: groupName,
        pull: true,
        put: (to, from, dragEl) => {
          if (typeof this.canDropCallback === 'function') {
            const componentName = dragEl.dataset.componentName || dragEl.dataset.name || '';
            const targetContainerRole = to.el.dataset.containerRole || to.el.dataset.role || 'container';
            return this.canDropCallback(componentName, targetContainerRole);
          }
          return true;
        },
      },
      animation: isReducedMotion ? 0 : 150,
      fallbackOnBody: true,
      swapThreshold: 0.65,
      autoScroll: true,
      delay: 180,
      delayOnTouchOnly: true,
      touchStartThreshold: 5,
      ghostClass: customOpts.ghostClass || 'designer-sortable-ghost',
      chosenClass: customOpts.chosenClass || 'designer-sortable-chosen',
      dragClass: customOpts.dragClass || 'designer-sortable-drag',
      onEnd: (evt) => {
        const { item, to, newIndex, oldIndex } = evt;
        if (typeof customOpts.onEnd === 'function') {
          customOpts.onEnd(evt);
        }
        if (typeof this.onMoveCallback === 'function') {
          const nodeId = item.dataset.nodeId || item.dataset.id || item.dataset.shellSection || '';
          const targetParentId = to.dataset.nodeId || to.dataset.id || null;
          this.onMoveCallback({
            nodeId,
            targetParentId,
            newIndex,
            oldIndex,
            item,
            to,
            evt,
          });
        }
        this.announceToScreenReader(`Öğe yeni konuma taşındı: sıra ${newIndex + 1}`);
      },
    };

    if (customOpts.handle !== undefined) {
      if (customOpts.handle) {
        defaultOpts.handle = customOpts.handle;
      }
    } else {
      defaultOpts.handle = '.designer-drag-handle, .builder-drag-handle';
    }

    const merged = { ...defaultOpts, ...customOpts };
    const sortableInstance = new Sortable(containerEl, merged);
    this.instances.push(sortableInstance);

    if (typeof window !== 'undefined') {
      window.activeSortableInstances = window.activeSortableInstances || [];
      window.activeSortableInstances.push(sortableInstance);
    }

    return sortableInstance;
  }

  announceToScreenReader(message) {
    if (typeof document === 'undefined') return;
    let liveRegion = document.querySelector('#designer-live-region');
    if (!liveRegion) {
      liveRegion = document.createElement('div');
      liveRegion.id = 'designer-live-region';
      liveRegion.setAttribute('role', 'status');
      liveRegion.setAttribute('aria-live', 'polite');
      liveRegion.style.position = 'absolute';
      liveRegion.style.width = '1px';
      liveRegion.style.height = '1px';
      liveRegion.style.margin = '-1px';
      liveRegion.style.overflow = 'hidden';
      liveRegion.style.clip = 'rect(0, 0, 0, 0)';
      document.body.appendChild(liveRegion);
    }
    liveRegion.textContent = message;
  }

  destroyAll() {
    for (const inst of this.instances) {
      try {
        if (inst && typeof inst.destroy === 'function') {
          inst.destroy();
        }
      } catch (err) {
      }
    }
    this.instances = [];
    if (typeof window !== 'undefined' && window.activeSortableInstances) {
      window.activeSortableInstances = window.activeSortableInstances.filter(
        (inst) => !this.instances.includes(inst)
      );
    }
  }
}
