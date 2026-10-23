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
      const fallbackLabel = c.label || String(c.name || '').replace(/[-_]+/g, ' ').replace(/\b\w/g, (ch) => ch.toUpperCase());
      const label = window.ForumDesignerI18n?.[`widget_${keyName}`] || fallbackLabel;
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
      hero: { title: 'text', subtitle: 'textarea', eyebrow: 'text', cta_primary_text: 'text', cta_primary_url: 'text', cta_secondary_text: 'text', cta_secondary_url: 'text', align: 'select:left,center,right', background: 'select:solid,gradient,glass' },
      'category-list': { title: 'text', subtitle: 'textarea', anime_title: 'text', anime_description: 'textarea', scope: 'select:all,showcase,root,subcategories', layout: 'select:grid,list,showcase', columns: 'select:1,2,3,4', show_subcategories: 'toggle', show_icons: 'toggle' },
      'forum-overview': { title: 'text', mode: 'select:inherit,tabs,columns', density: 'select:inherit,comfortable,compact' },
      'last-topics': { title: 'text', limit: 'number', show_avatars: 'toggle' },
      announcement: { title: 'text', message: 'textarea', badge: 'text', variant: 'select:info,warning,success,danger', dismissible: 'toggle' },
      'active-members': { title: 'text', limit: 'number', show_avatars: 'toggle' },
      leaderboard: { title: 'text', period: 'select:all_time,monthly,weekly', limit: 'number', show_podium: 'toggle' },
      'forum-stats': { title: 'text', scope: 'select:global,category', columns: 'number' },
      'reply-editor': { title: 'text', placeholder: 'text', button_text: 'text', show_preview: 'toggle', show_attachments: 'toggle' },
      'thread-list': { title: 'text', limit: 'number' },
      'post-list': { title: 'text' },
      'search-box': { title: 'text', placeholder: 'text', button_text: 'text', action_url: 'text' },
      'category-header': { title: 'text', subtitle: 'textarea', button_text: 'text', show_actions: 'toggle', show_description: 'toggle' },
      blog_slider: { enabled: 'toggle', period: 'select:7d,30d,all', limit: 'number', autoplay: 'toggle' },
      'blog-slider': { enabled: 'toggle', period: 'select:7d,30d,all', limit: 'number', autoplay: 'toggle' },
    };
    return defaults[componentName] || { title: 'text', subtitle: 'textarea' };
  }
}
