import { DesignerWidgetRenderer } from './DesignerWidgetRenderer.js';

export class DesignerQuickPicker {
  constructor(options = {}) {
    this.catalog = options.catalog || [];
    this.onAddComponent = options.onAddComponent || (() => {});
    this.onSwitchTab = options.onSwitchTab || (() => {});
  }

  setCatalog(catalog) {
    this.catalog = catalog || [];
  }

  openComponentPicker(targetCol = null) {
    if (!Array.isArray(this.catalog) || this.catalog.length === 0) {
      this.onSwitchTab('catalog');
      return;
    }
    if (window.Swal) {
      const itemsHtml = this.catalog.map((c) => {
        const keyName = c.name ? c.name.replace(/-/g, '_') : '';
        const label = window.ForumDesignerI18n?.[`widget_${keyName}`] || c.name;
        const icon = c.icon ? (c.icon.startsWith('fa-') ? c.icon : `fa-${c.icon}`) : 'fa-cube';
        return `
          <div class="quick-picker-card" data-comp-name="${DesignerWidgetRenderer.escapeAttr(c.name)}">
            <div class="quick-picker-icon"><i class="fa-solid ${icon}"></i></div>
            <div class="min-w-0 flex-1">
              <div class="font-bold text-xs truncate text-white">${DesignerWidgetRenderer.escapeHtml(label)}</div>
              <div class="text-[10px] text-muted truncate">${DesignerWidgetRenderer.escapeHtml(window.ForumDesignerI18n?.add_to_canvas || '')}</div>
            </div>
            <i class="fa-solid fa-plus text-primary text-xs ml-auto"></i>
          </div>
        `;
      }).join('');

      window.Swal.fire({
        title: window.ForumDesignerI18n?.quick_picker_title || '',
        html: `<p class="text-xs text-muted mb-3">${DesignerWidgetRenderer.escapeHtml(window.ForumDesignerI18n?.quick_picker_desc || '')}</p><div class="quick-picker-grid">${itemsHtml}</div>`,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: window.ForumDesignerI18n?.cancel_btn || '',
        customClass: { popup: 'bg-slate-900 border border-slate-700 text-white rounded-xl shadow-2xl max-w-lg' },
        didOpen: (modal) => {
          modal.querySelectorAll('.quick-picker-card').forEach((card) => {
            card.addEventListener('click', () => {
              const compName = card.dataset.compName;
              if (compName) {
                window.Swal.close();
                this.onAddComponent(compName, targetCol);
                if (window.Swal) {
                  window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: window.ForumDesignerI18n?.component_added || '',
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
      this.onSwitchTab('catalog');
    }
  }

  static createNewNode(compName, catalog = []) {
    const catalogItem = catalog.find((c) => c.name === compName) || {};
    const defaultProps = Object.assign({}, catalogItem.default_props || {});
    const uniqueId = `w_${compName.replace(/-/g, '_')}_${Date.now()}`;
    return {
      id: uniqueId,
      name: compName,
      type: 'component',
      props: defaultProps,
      children: [],
    };
  }
}
