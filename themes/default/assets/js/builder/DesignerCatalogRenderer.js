export class DesignerCatalogRenderer {
  constructor(sortableAdapter) {
    this.sortableAdapter = sortableAdapter;
  }

  renderCatalog(container, catalog, callbacks = {}) {
    if (!container) return;

    if (!Array.isArray(catalog) || catalog.length === 0) {
      container.innerHTML = `<p class="text-xs text-muted col-span-2">${window.ForumDesignerI18n?.empty_catalog || ''}</p>`;
      return;
    }

    container.innerHTML = catalog.map((c) => {
      const keyName = c.name ? c.name.replace(/-/g, '_') : '';
      const label = window.ForumDesignerI18n?.[`widget_${keyName}`] || c.name;
      const icon = c.icon ? (c.icon.startsWith('fa-') ? c.icon : `fa-${c.icon}`) : 'fa-cube';
      return `
        <div class="designer-catalog-item" data-component-name="${c.name}">
          <div class="flex items-center gap-2 min-w-0">
            <i class="fa-solid ${icon} text-primary text-base"></i>
            <span class="font-semibold text-xs truncate max-w-full">${label}</span>
          </div>
          <button type="button" class="designer-catalog-add-btn" data-add-component="${c.name}" title="${window.ForumDesignerI18n?.add_widget || ''}">
            <i class="fa-solid fa-plus text-[10px]"></i>
          </button>
        </div>
      `;
    }).join('');

    container.querySelectorAll('.designer-catalog-add-btn').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const compName = btn.dataset.addComponent;
        if (compName && callbacks.onAddComponent) {
          callbacks.onAddComponent(compName);
        }
      });
    });

    this.sortableAdapter?.makeSortable(container, 'builder-widgets', {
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

  filterCatalogItems(query, panel) {
    const items = panel?.querySelectorAll('.designer-catalog-item') || [];
    items.forEach((item) => {
      const text = item.textContent.toLowerCase();
      item.style.display = text.includes(query) ? '' : 'none';
    });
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
      countdown: { title: 'text', target_date: 'text', description: 'textarea' },
      'custom-progress': { label: 'text', percent: 'text', variant: 'select:primary,success,warning,danger' },
      progress: { label: 'text', percent: 'text', variant: 'select:primary,success,warning,danger' },
      'custom-tabs': { tab1_title: 'text', tab1_content: 'textarea', tab2_title: 'text', tab2_content: 'textarea' },
      tabs: { tab1_title: 'text', tab1_content: 'textarea', tab2_title: 'text', tab2_content: 'textarea' },
      'custom-quote': { quote: 'textarea', author: 'text', role: 'text' },
      quote: { quote: 'textarea', author: 'text', role: 'text' },
      'custom-embed': { url: 'text', title: 'text', height: 'select:sm,md,lg' },
      embed: { url: 'text', title: 'text', height: 'select:sm,md,lg' },
      'custom-stats-grid': { stat1_label: 'text', stat1_value: 'text', stat2_label: 'text', stat2_value: 'text', stat3_label: 'text', stat3_value: 'text' },
      'stats-grid': { stat1_label: 'text', stat1_value: 'text', stat2_label: 'text', stat2_value: 'text', stat3_label: 'text', stat3_value: 'text' },
      'custom-cta': { title: 'text', subtitle: 'textarea', button_text: 'text', button_url: 'text', variant: 'select:primary,glass,outline' },
      cta: { title: 'text', subtitle: 'textarea', button_text: 'text', button_url: 'text', variant: 'select:primary,glass,outline' },
      'custom-testimonial': { comment: 'textarea', author: 'text', role: 'text', variant: 'select:default,glass,border' },
      testimonial: { comment: 'textarea', author: 'text', role: 'text', variant: 'select:default,glass,border' },
      'reply-editor': { title: 'text' },
      'thread-list': { title: 'text' },
      'post-list': { title: 'text' },
      'search-box': { title: 'text' },
      'category-header': { title: 'text' },
      blog_slider: { enabled: 'toggle', period: 'select:7d,30d,all', limit: 'number', autoplay: 'toggle' },
      'blog-slider': { enabled: 'toggle', period: 'select:7d,30d,all', limit: 'number', autoplay: 'toggle' },
    };
    return defaults[componentName] || { title: 'text' };
  }
}
