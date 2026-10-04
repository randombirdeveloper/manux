export class DesignerCanvasHandles {
  static injectCanvasDragHandles(callbacks = {}) {
    this.removeCanvasDragHandles();
    const handleHtml = '<span class="builder-drag-handle"><i class="fa-solid fa-grip-vertical"></i></span>';
    const targets = [
      '.site-header__brand',
      '.site-header__search',
      '.site-header__nav',
      '.navbar.site-header__nav',
      '.site-header__utilities',
      '.site-footer__col > div',
      '.site-footer__col > h3',
      '.site-footer__col > .footer-brand',
      '.site-footer__col > .footer-newsletter',
      '.footer-nav-list > li',
      '.builder-widget-wrapper',
      '.sidebar-nav__item',
    ];

    for (const selector of targets) {
      document.querySelectorAll(selector).forEach((el) => {
        if (!el.querySelector(':scope > .builder-drag-handle')) {
          el.insertAdjacentHTML('afterbegin', handleHtml);
        }
      });
    }

    document.querySelectorAll('.site-footer__col').forEach((col) => {
      if (!col.querySelector(':scope > .footer-col-drag-handle')) {
        const colBadge = document.createElement('span');
        colBadge.className = 'footer-col-drag-handle';
        colBadge.title = window.ForumDesignerI18n?.drag_footer_col || '';
        colBadge.innerHTML = '<i class="fa-solid fa-arrows-left-right"></i>';
        col.insertAdjacentElement('afterbegin', colBadge);
      }
    });

    document.querySelectorAll('.sidebar-nav__section-title').forEach((title) => {
      if (!title.querySelector(':scope > .sidebar-section-drag-handle')) {
        const secBadge = document.createElement('span');
        secBadge.className = 'sidebar-section-drag-handle';
        secBadge.title = window.ForumDesignerI18n?.drag_sidebar_section || '';
        secBadge.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        title.appendChild(secBadge);
      }
    });

    document.querySelectorAll('[data-builder-section]').forEach((sec) => {
      if (!sec.querySelector(':scope > .inner-section-drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'inner-section-drag-handle builder-drag-handle';
        handle.innerHTML = '<i class="fa-solid fa-grip-lines"></i>';
        sec.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('[data-shell-section]').forEach((sec) => {
      const secKey = sec.dataset.shellSection || '';
      if (!secKey.startsWith('shell-') && !['header', 'main', 'stats', 'footer'].includes(secKey)) return;
      if (!sec.querySelector(':scope > .section-drag-handle')) {
        let labelKey = 'drag_section';
        if (secKey.includes('header')) labelKey = 'section_header';
        else if (secKey.includes('main')) labelKey = 'section_main';
        else if (secKey.includes('stat')) labelKey = 'section_stats';
        else if (secKey.includes('footer')) labelKey = 'section_footer';
        const secLabel = window.ForumDesignerI18n?.[labelKey] || window.ForumDesignerI18n?.drag_section || '';
        const badge = document.createElement('span');
        badge.className = 'section-drag-handle';
        badge.innerHTML = `<i class="fa-solid fa-arrows-up-down-left-right"></i> <span>${secLabel}</span>`;
        sec.insertAdjacentElement('afterbegin', badge);
      }
    });

    document.querySelectorAll('.stat-metric-card').forEach((card) => {
      if (!card.querySelector(':scope > .builder-drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'builder-drag-handle';
        handle.title = window.ForumDesignerI18n?.drag_stat_card || '';
        handle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        card.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('.category-card').forEach((card) => {
      if (!card.querySelector(':scope > .category-card__drag-handle')) {
        const handle = document.createElement('span');
        handle.className = 'category-card__drag-handle builder-drag-handle';
        handle.title = window.ForumDesignerI18n?.drag_category || '';
        handle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';
        card.insertAdjacentElement('afterbegin', handle);
      }
    });

    document.querySelectorAll('.builder-widget-wrapper, [data-shell-widget], [data-builder-section], [data-builder-col]').forEach((el) => {
      const nodeId = el.dataset.shellWidget || el.dataset.widgetId || el.dataset.builderSection || el.dataset.builderCol || el.id;
      if (!nodeId) return;
      const node = callbacks.findNode?.(nodeId)?.node;
      if (!el.querySelector(':scope > .builder-element-toolbar') && callbacks.buildToolbar) {
        const toolbar = callbacks.buildToolbar(node || { id: nodeId, name: nodeId });
        el.insertAdjacentHTML('afterbegin', toolbar);
      }
      const isVisible = node?.props?.visible !== false;
      el.classList.toggle('builder-node--hidden', !isVisible);
      if (!isVisible) {
        el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || '';
      }
    });

    this.injectCanvasAddButtons(callbacks.onOpenPicker);
  }

  static removeCanvasDragHandles() {
    document.querySelectorAll('.builder-element-toolbar, .builder-drag-handle, .section-drag-handle, .footer-col-drag-handle, .sidebar-section-drag-handle, .inner-section-drag-handle, .category-drag-handle, .category-card__drag-handle, .builder-add-component-zone').forEach((h) => h.remove());
    document.querySelectorAll('.builder-node--hidden').forEach((el) => {
      el.classList.remove('builder-node--hidden');
      delete el.dataset.hiddenHint;
    });
  }

  static injectCanvasAddButtons(onOpenPicker) {
    document.querySelectorAll('.builder-add-component-zone').forEach((z) => z.remove());
    const containers = document.querySelectorAll('[data-shell-container], [data-builder-col], .builder-column');
    for (const col of containers) {
      if (col.classList.contains('site-footer__grid') || col.dataset.shellContainer === 'footer-columns') continue;
      const colId = col.dataset.shellContainer || col.dataset.builderCol || col.id;
      const zone = document.createElement('div');
      zone.className = 'builder-add-component-zone';
      zone.dataset.containerId = colId || '';
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'builder-add-component-btn';
      btn.innerHTML = `<i class="fa-solid fa-circle-plus"></i> <span>${window.ForumDesignerI18n?.add_component_zone || ''}</span>`;
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        onOpenPicker?.(col);
      });
      zone.appendChild(btn);
      col.appendChild(zone);
    }
  }
}
