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

    const name = String(node.name || node.component || '');
    const isCustomOrSlider = name.startsWith('custom-') || [
      'countdown', 'progress', 'tabs', 'quote', 'embed',
      'stats-grid', 'cta', 'testimonial', 'blog_slider', 'blog-slider'
    ].includes(name);

    const hasLiveForumDom = !isCustomOrSlider
      && !canvasEl.querySelector('[data-widget-preview-placeholder]')
      && Boolean(canvasEl.querySelector('.hero-card, .category-showcase, .categories-archive-section, .last-topics-card, .announcement-banner, .active-members-card, .site-statistics-section, .search-card, .category-header-card, .thread-reply-card, .forum-card, .panel, .card'));

    if (hasLiveForumDom && this.updateForumWidgetDomInPlace(canvasEl, node)) {
      return;
    }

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

  static updateForumWidgetDomInPlace(canvasEl, node) {
    const p = node?.props || {};
    let updated = false;

    if (p.title !== undefined && String(p.title).trim() !== '') {
      const titleVal = String(p.title);
      const titleEl = canvasEl.querySelector(
        '.hero-card__title, .category-showcase__section:first-of-type .category-showcase__title span, .categories-archive__title span:last-child, .statistics-header__title > span:last-child, .panel__title > span:last-child, .announcement-banner__title, .category-header__title, .thread-reply-card__title, .search-card__label, .card-header h3, .forum-overview-header__title'
      ) || canvasEl.querySelector('h1, h2, h3');
      if (titleEl) {
        titleEl.textContent = titleVal;
        updated = true;
      }
    }

    const subText = p.subtitle ?? p.description ?? p.message;
    if (subText !== undefined && String(subText).trim() !== '') {
      const subEl = canvasEl.querySelector(
        '.hero-card__subtitle, .category-showcase__section:first-of-type .category-showcase__description, .category-header__desc, .announcement-banner__text, .panel__subtitle'
      );
      if (subEl) {
        subEl.textContent = String(subText);
        updated = true;
      }
    }

    if (p.anime_title !== undefined && String(p.anime_title).trim() !== '') {
      const animeIcon = canvasEl.querySelector('.category-showcase__title-icon--anime');
      const animeSpan = animeIcon?.parentElement?.querySelector('span');
      if (animeSpan) {
        animeSpan.textContent = String(p.anime_title);
        updated = true;
      }
    }

    if (p.anime_description !== undefined && String(p.anime_description).trim() !== '') {
      const animeIcon = canvasEl.querySelector('.category-showcase__title-icon--anime');
      const animeDesc = animeIcon?.closest('.category-showcase__heading')?.querySelector('.category-showcase__description');
      if (animeDesc) {
        animeDesc.textContent = String(p.anime_description);
        updated = true;
      }
    }

    if (p.eyebrow !== undefined && String(p.eyebrow).trim() !== '') {
      const eyebrowEl = canvasEl.querySelector('.hero-card__eyebrow');
      if (eyebrowEl) {
        eyebrowEl.innerHTML = `<span></span>${ String(p.eyebrow).replace(/</g, '&lt;') }`;
        updated = true;
      }
    }

    if (p.cta_primary_text !== undefined && String(p.cta_primary_text).trim() !== '') {
      const primaryBtn = canvasEl.querySelector('.hero-card__actions .btn--primary span, .hero-card__actions .btn:first-child span');
      if (primaryBtn) {
        primaryBtn.textContent = String(p.cta_primary_text);
        updated = true;
      }
    }

    if (p.cta_secondary_text !== undefined && String(p.cta_secondary_text).trim() !== '') {
      const secBtn = canvasEl.querySelector('.hero-card__actions .btn--secondary span');
      if (secBtn) {
        secBtn.textContent = String(p.cta_secondary_text);
        updated = true;
      }
    }

    if (p.button_text !== undefined && String(p.button_text).trim() !== '') {
      const btnEl = canvasEl.querySelector('.search-card__btn, .category-header__action span, #reply-submit-btn span, .announcement-banner__cta span');
      if (btnEl) {
        btnEl.textContent = String(p.button_text);
        updated = true;
      }
    }

    if (p.placeholder !== undefined && String(p.placeholder).trim() !== '') {
      const inputEl = canvasEl.querySelector('input[type="search"], input[type="text"], textarea');
      if (inputEl) {
        inputEl.setAttribute('placeholder', String(p.placeholder));
        updated = true;
      }
    }

    return updated;
  }
}
