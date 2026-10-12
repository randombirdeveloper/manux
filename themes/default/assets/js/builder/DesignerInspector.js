import { DesignerWidgetRenderer } from './DesignerWidgetRenderer.js';
import { DesignerPropertyControls } from './DesignerPropertyControls.js';

export class DesignerInspector {
  constructor(options = {}) {
    this.treeRenderer = options.treeRenderer;
    this.catalogRenderer = options.catalogRenderer;
  }

  escapeHtml(str) {
    return DesignerWidgetRenderer.escapeHtml(str);
  }

  escapeAttr(str) {
    return DesignerWidgetRenderer.escapeAttr(str);
  }

  renderWidgetPreviewHtml(node) {
    const displayInfo = this.treeRenderer?.getNodeDisplayInfo(node) || {};
    return DesignerWidgetRenderer.renderWidgetPreviewHtml(node, displayInfo);
  }

  getNodePath(nodeId, draft, scope = 'shell') {
    const doc = draft?.documents?.[scope] || draft?.documents?.shell;
    if (!doc || !Array.isArray(doc.nodes)) return [];
    const path = [];

    const find = (nodes, currentPath) => {
      for (const item of nodes) {
        const next = [...currentPath, item];
        if (item.id === nodeId) {
          path.push(...next);
          return true;
        }
        if (Array.isArray(item.children) && find(item.children, next)) {
          return true;
        }
      }
      return false;
    };

    find(doc.nodes, []);
    return path;
  }

  buildBreadcrumbHtml(node, draft, scope = 'shell') {
    const path = this.getNodePath(node?.id, draft, scope);
    if (!path || path.length === 0) return '';

    const itemsHtml = path.map((item, index) => {
      const isLast = index === path.length - 1;
      const info = this.treeRenderer?.getNodeDisplayInfo(item) || { label: item.name || item.id };
      const label = info.label;
      if (isLast) {
        return `<span class="designer-breadcrumb__item active truncate" title="${label}">${label}</span>`;
      }
      return `
        <button type="button" class="designer-breadcrumb__item truncate" data-breadcrumb-node-id="${item.id}" title="${label}">
          ${label}
        </button>
        <i class="fa-solid fa-chevron-right designer-breadcrumb__separator text-[9px] text-text-muted"></i>
      `;
    }).join('');

    return `<nav class="designer-breadcrumb flex items-center gap-1.5 p-2 mb-2 rounded bg-surface border border-border text-xs overflow-x-auto">${itemsHtml}</nav>`;
  }

  buildElementToolbarHtml(node) {
    const i18n = window.ForumDesignerI18n || {};
    const info = this.treeRenderer?.getNodeDisplayInfo(node || {}) || {};
    const isVisible = node?.props?.visible !== false;
    const eyeIcon = isVisible ? 'fa-eye' : 'fa-eye-slash';
    const title = this.escapeHtml(info.label || node?.name || node?.id || '');
    return `
      <div class="builder-element-toolbar" data-toolbar-node-id="${node?.id || ''}">
        <span class="builder-drag-handle" title="${i18n.drag_handle_label || ''}"><i class="fa-solid fa-grip-vertical"></i></span>
        <span class="builder-toolbar-title">${title}</span>
        <button type="button" class="builder-toolbar-btn builder-toolbar-btn--toggle-visibility" data-action="toggle-visibility" title="${i18n.toggle_visibility || ''}">
          <i class="fa-solid ${eyeIcon}"></i>
        </button>
        <button type="button" class="builder-toolbar-btn builder-toolbar-btn--delete" data-action="delete-node" title="${i18n.delete_btn || ''}">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    `;
  }

  renderPropertyEditor(container, node, context = {}, callbacks = {}) {
    if (!container) return;

    if (!node) {
      const allWidgets = context.allWidgets || [];
      let selectHtml = '';
      if (allWidgets.length > 0) {
        selectHtml = `
          <div class="mt-4 p-3 rounded-xl border border-border bg-surface/60 space-y-2">
            <label class="text-xs font-semibold text-text-main block">${window.ForumDesignerI18n?.quick_picker_title || ''}</label>
            <select class="designer-input designer-prop-select w-full text-xs" id="designer-quick-node-select">
              <option value="">-- ${window.ForumDesignerI18n?.quick_picker_desc || ''} --</option>
              ${allWidgets.map((w) => {
                const info = this.treeRenderer?.getNodeDisplayInfo(w) || { label: w.name || w.id };
                return `<option value="${w.id}">${info.label} (${w.id})</option>`;
              }).join('')}
            </select>
          </div>
        `;
      }
      container.innerHTML = `
        <div class="status-card status-card--neutral status-card--compact">
          <div class="status-card__icon"><i class="fa-solid fa-arrow-pointer"></i></div>
          <div class="status-card__content"><p class="status-card__message">${window.ForumDesignerI18n?.no_component_selected || ''}</p></div>
        </div>
        ${selectHtml}
      `;
      const quickSelect = container.querySelector('#designer-quick-node-select');
      if (quickSelect) {
        quickSelect.addEventListener('change', (e) => {
          if (e.target.value && callbacks.onSelectNode) {
            callbacks.onSelectNode(e.target.value);
          }
        });
      }
      return;
    }

    const catalog = context.catalog || [];
    const catalogItem = catalog.find((c) => c.name === node.name) || {};
    const editableProps = catalogItem.editable_props || this.catalogRenderer?.getFallbackEditableProps(node.name) || { title: 'text' };
    const { icon, label } = this.treeRenderer?.getNodeDisplayInfo(node) || { icon: 'fa-cube', label: node.name || node.id };
    const editingTitle = (window.ForumDesignerI18n?.editing_props_for || '').replace(':name', label);
    const breadcrumbHtml = this.buildBreadcrumbHtml(node, context.draft, context.selectedScope || 'shell');

    const currentViewport = context.currentViewport || 'desktop';
    const isOverride = currentViewport !== 'desktop';
    const overrideBadge = isOverride
      ? `<div class="flex items-center justify-between p-2 mb-2 rounded bg-amber-500/10 border border-amber-500/20 text-xs text-amber-500">
           <span>${currentViewport.toUpperCase()} Override</span>
           <button type="button" class="btn btn--ghost btn--xs text-amber-500 hover:underline" data-action="reset-responsive-override">
             <i class="fa-solid fa-rotate-left mr-1"></i><span>${window.ForumDesignerI18n?.reset_override || ''}</span>
           </button>
         </div>`
      : '';

    let fieldsHtml = '';
    const propKeys = Object.keys(editableProps);

    if (propKeys.length === 0) {
      fieldsHtml = `
        <div class="designer-empty-props-hint">
          <i class="fa-solid fa-sliders"></i>
          <p class="font-medium">${window.ForumDesignerI18n?.no_editable_props_hint || ''}</p>
        </div>
      `;
    } else {
      for (const propKey of propKeys) {
        const activeDocument = context.draft?.documents?.[context.selectedScope || 'shell'];
        const vpOverrides = isOverride ? (activeDocument?.responsive_overrides?.[currentViewport]?.[node.id] || {}) : {};
        const currentVal = vpOverrides[propKey] ?? node.props?.[propKey] ?? catalogItem.default_props?.[propKey] ?? '';
        fieldsHtml += DesignerPropertyControls.renderFieldHtml(propKey, editableProps[propKey], currentVal);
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
            <span>${window.ForumDesignerI18n?.delete_confirm || ''}</span>
          </button>
        </div>
      </div>
    `;

    this.bindPropertyEvents(container, node, callbacks);
  }

  bindPropertyEvents(container, node, callbacks = {}) {
    container.querySelectorAll('input.designer-prop-input, textarea.designer-prop-input, select.designer-prop-select, input.designer-prop-color').forEach((input) => {
      input.addEventListener('input', (e) => {
        const key = e.target.dataset.propKey;
        const val = e.target.type === 'number' ? (e.target.value === '' ? '' : Number(e.target.value)) : e.target.value;
        if (callbacks.onUpdateProp) callbacks.onUpdateProp(node.id, key, val);
      });
    });

    container.querySelectorAll('.designer-prop-toggle').forEach((toggle) => {
      toggle.addEventListener('change', (e) => {
        const key = e.target.dataset.propKey;
        if (callbacks.onUpdateProp) callbacks.onUpdateProp(node.id, key, e.target.checked);
      });
    });

    container.querySelectorAll('.designer-prop-wysiwyg').forEach((editor) => {
      editor.addEventListener('input', (e) => {
        const key = e.target.dataset.propKey;
        if (callbacks.onUpdateProp) callbacks.onUpdateProp(node.id, key, e.target.innerHTML);
      });
    });

    container.querySelectorAll('[data-wysiwyg-cmd]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        document.execCommand(e.currentTarget.dataset.wysiwygCmd, false, null);
      });
    });

    container.querySelectorAll('.btn-add-item').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        node.props = node.props || {};
        node.props[key] = Array.isArray(node.props[key]) ? [...node.props[key], ''] : [''];
        if (callbacks.onRefresh) callbacks.onRefresh(node);
      });
    });

    container.querySelectorAll('.btn-remove-item').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        const key = e.currentTarget.dataset.prop;
        const idx = parseInt(e.currentTarget.dataset.index, 10);
        if (Array.isArray(node.props?.[key])) {
          node.props[key].splice(idx, 1);
          if (callbacks.onRefresh) callbacks.onRefresh(node);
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
          if (callbacks.onRefresh) callbacks.onRefresh(node);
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
          if (callbacks.onRefresh) callbacks.onRefresh(node);
        }
      });
    });

    container.querySelectorAll('.designer-list-item-input').forEach((input) => {
      input.addEventListener('input', (e) => {
        const key = e.target.dataset.prop;
        const idx = parseInt(e.target.dataset.index, 10);
        if (Array.isArray(node.props?.[key])) {
          node.props[key][idx] = e.target.value;
          if (callbacks.onListItemChange) callbacks.onListItemChange(node);
        }
      });
    });

    const resetOverrideBtn = container.querySelector('[data-action="reset-responsive-override"]');
    if (resetOverrideBtn) {
      resetOverrideBtn.addEventListener('click', () => {
        if (callbacks.onResetOverride) callbacks.onResetOverride(node);
      });
    }

    const deleteBtn = container.querySelector('[data-action="delete-node"]');
    if (deleteBtn) {
      deleteBtn.addEventListener('click', () => {
        if (callbacks.onDeleteNode) callbacks.onDeleteNode(node.id);
      });
    }
  }
}
