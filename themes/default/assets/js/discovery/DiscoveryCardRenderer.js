export class DiscoveryCardRenderer {
  constructor(controller) {
    this.controller = controller;
    this.container = controller.container;
  }

  escape(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  appendCards(items) {
    if (!items || items.length === 0) {
      if (this.container.querySelectorAll('.feed-card').length === 0) {
        this.controller.setFeedState('empty');
      }
      return;
    }

    const fragment = document.createDocumentFragment();
    items.forEach((card) => {
      const contentKey = card.content_key || (card.content_type && card.content_id ? `${card.content_type}:${card.content_id}` : `thread:${card.thread_id}`);
      const threadId = card.thread_id ? Number(card.thread_id) : null;
      if (contentKey && this.container.querySelector(`[data-content-key="${contentKey}"]`)) return;
      if (threadId && this.container.querySelector(`[data-thread-id="${threadId}"]`)) return;

      let cardEl = null;
      if (card.html && typeof card.html === 'string') {
        const dummy = document.createElement('div');
        dummy.innerHTML = card.html.trim();
        cardEl = dummy.firstElementChild;
      }
      if (!cardEl) {
        cardEl = this.createCardElement(card);
      }
      if (cardEl) {
        fragment.appendChild(cardEl);
        this.controller.observeCardTelemetry(cardEl);
      }
    });

    this.container.querySelector('#feed-empty-state')?.remove();
    this.container.querySelector('#feed-error-state')?.remove();
    this.container.appendChild(fragment);

    if (typeof window !== 'undefined') {
      if (typeof window.DataSaver?.processContainer === 'function') {
        window.DataSaver.processContainer(this.container);
      } else if (typeof window.DataSaver?.refreshMedia === 'function') {
        window.DataSaver.refreshMedia(this.container);
      }
    }
  }

  renderEmptyState() {
    if (this.container.querySelector('#feed-empty-state')) return;
    const template = document.getElementById('feed-empty-state-template');
    if (template && template.content && template.content.querySelector('#feed-empty-state')) {
      const clone = template.content.cloneNode(true);
      this.container.appendChild(clone);
      return;
    }

    const empty = document.createElement('div');
    empty.id = 'feed-empty-state';
    const title = window.ForumFeedI18n?.empty_title || '';
    const desc = window.ForumFeedI18n?.empty_desc || '';
    const backToHome = window.ForumFeedI18n?.back_to_home || '';
    empty.innerHTML = `
      <div class="card status-card status-card--info badge--info status-card--motion" role="status">
        <div class="status-card__icon-wrap" aria-hidden="true">
          <i class="fa-solid fa-compass"></i>
        </div>
        <div class="status-card__content">
          <h4 class="status-card__title">${this.escape(title)}</h4>
          <div class="status-card__message">${this.escape(desc)}</div>
        </div>
        <div class="status-card__actions">
          <a href="/" class="btn btn--primary btn--sm"><i class="fa-solid fa-house mr-1.5" aria-hidden="true"></i>${this.escape(backToHome)}</a>
        </div>
      </div>
    `;
    this.container.appendChild(empty);
  }

  renderErrorState(err) {
    if (this.container.querySelector('#feed-error-state')) return;
    this.container.querySelector('#feed-empty-state')?.remove();

    const errorBox = document.createElement('div');
    errorBox.id = 'feed-error-state';
    const errorMessage = err?.message || window.ForumFeedI18n?.error_load || '';
    const retryText = window.ForumFeedI18n?.retry || '';
    errorBox.innerHTML = `
      <div class="card status-card status-card--danger badge--danger status-card--motion" role="status">
        <div class="status-card__icon-wrap" aria-hidden="true">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div class="status-card__content">
          <h4 class="status-card__title">${this.escape(errorMessage)}</h4>
        </div>
        <div class="status-card__actions">
          <button type="button" class="btn btn--primary btn--sm" data-action="feed-retry">
            <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>${this.escape(retryText)}
          </button>
        </div>
      </div>
    `;

    const retryBtn = errorBox.querySelector('[data-action="feed-retry"]');
    if (retryBtn) {
      retryBtn.addEventListener('click', () => {
        errorBox.remove();
        this.controller.resetAndReload();
      }, { signal: this.controller.lifecycleAbortController.signal });
    }

    this.container.appendChild(errorBox);
  }

  createCardElement(card) {
    const isDiscovery = Boolean(card.is_discovery);
    const reasonLabels = {
      recommended: window.ForumFeedI18n?.reason_recommended || '',
      discovery: window.ForumFeedI18n?.reason_discovery || '',
      popular: window.ForumFeedI18n?.reason_popular || '',
      explore: window.ForumFeedI18n?.reason_explore || '',
      relevant: window.ForumFeedI18n?.reason_relevant || '',
    };
    const reasonText = reasonLabels[card.reason_code] || reasonLabels.recommended;
    const authorAvatar = card.author?.avatar || '/assets/images/default-avatar.png';
    const authorName = card.author?.name || window.ForumFeedI18n?.guest || '';
    const categoryName = card.category?.name || window.ForumFeedI18n?.general_category || '';
    const continueReading = window.ForumFeedI18n?.continue_reading || '';
    const notInterested = window.ForumFeedI18n?.not_interested || '';
    const hideTopic = window.ForumFeedI18n?.hide_topic || '';
    const muteCategory = window.ForumFeedI18n?.mute_category || '';
    const muteAuthor = window.ForumFeedI18n?.mute_author || '';
    const contentOptions = window.ForumFeedI18n?.content_options || '';
    const contentType = card.content_type || 'thread';
    const contentId = card.content_id || card.thread_id || 0;
    const contentKey = card.content_key || `${contentType}:${contentId}`;
    const threadId = card.thread_id || (contentType === 'thread' ? contentId : 0);

    const article = document.createElement('article');
    article.className = `feed-card ${isDiscovery ? 'feed-card--discovery' : ''} feed-card--${this.escape(contentType)}`;
    article.setAttribute('data-content-type', contentType);
    article.setAttribute('data-content-id', contentId);
    article.setAttribute('data-content-key', contentKey);
    article.setAttribute('data-thread-id', threadId);
    article.setAttribute('data-category-id', card.category?.id || 0);
    article.setAttribute('data-author-id', card.author?.id || 0);

    const coverWrap = card.cover_image ? `
      <div class="feed-card__cover-wrap">
        <a href="${this.escape(card.url)}" tabindex="-1" aria-hidden="true">
          <img src="${this.escape(card.cover_image)}" alt="${this.escape(card.title)}" class="feed-card__cover" loading="lazy" />
        </a>
      </div>
    ` : '';

    article.innerHTML = `
      <div class="feed-card__header">
        <div class="feed-card__author-info">
          <a href="${this.escape(card.author?.url || '#')}" class="feed-card__avatar-link" title="${this.escape(authorName)}">
            <img src="${this.escape(authorAvatar)}" alt="${this.escape(authorName)}" class="feed-card__avatar" loading="lazy" />
          </a>
          <div class="feed-card__meta">
            <a href="${this.escape(card.author?.url || '#')}" class="feed-card__author-name">${this.escape(authorName)}</a>
            <div class="feed-card__submeta">
              <a href="${this.escape(card.category?.url || '#')}" class="feed-card__category-badge">${this.escape(categoryName)}</a>
              <span class="feed-card__dot">•</span>
              <time class="feed-card__time">${this.escape(card.created_at_human || '')}</time>
            </div>
          </div>
        </div>
        <div class="feed-card__header-actions">
          <span class="feed-card__reason-badge feed-card__reason-badge--${this.escape(card.reason_code || 'relevant')}">
            ${this.escape(reasonText)}
          </span>
          <div class="feed-card__menu-dropdown">
            <button type="button" class="feed-card__menu-btn" aria-label="${this.escape(contentOptions)}" aria-expanded="false" data-menu-toggle>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>
            </button>
            <div class="feed-card__menu-popover" hidden>
              <button type="button" class="feed-card__menu-item" data-action="not_interested" data-content-type="${this.escape(contentType)}" data-content-id="${contentId}" data-thread-id="${threadId}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                ${this.escape(notInterested)}
              </button>
              <button type="button" class="feed-card__menu-item" data-action="hide" data-content-type="${this.escape(contentType)}" data-content-id="${contentId}" data-thread-id="${threadId}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                ${this.escape(hideTopic)}
              </button>
              <button type="button" class="feed-card__menu-item" data-action="mute" data-target-type="category" data-target-id="${card.category?.id || 0}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5L6 9H2v6h4l5 4V5z"></path><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>
                ${this.escape(muteCategory)}
              </button>
              ${card.author?.id ? `
              <button type="button" class="feed-card__menu-item" data-action="mute" data-target-type="author" data-target-id="${card.author.id}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="18" y1="8" x2="23" y2="13"></line><line x1="23" y1="8" x2="18" y2="13"></line></svg>
                ${this.escape(muteAuthor)}
              </button>
              ` : ''}
            </div>
          </div>
        </div>
      </div>

      ${coverWrap}

      <div class="feed-card__body">
        <h2 class="feed-card__title">
          <a href="${this.escape(card.url)}" class="feed-card__title-link">${this.escape(card.title)}</a>
        </h2>
        <p class="feed-card__excerpt">${this.escape(card.safe_excerpt)}</p>
      </div>

      <div class="feed-card__footer">
        <div class="feed-card__stats">
          <span class="feed-card__stat">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            <span>${card.stats?.replies || 0}</span>
          </span>
          <span class="feed-card__stat">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            <span>${card.stats?.views || 0}</span>
          </span>
        </div>
        <div class="feed-card__read-more">
          <a href="${this.escape(card.url)}" class="feed-card__read-btn">
            ${this.escape(continueReading)}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
          </a>
        </div>
      </div>
    `;

    if (this.controller.userId <= 0) {
      article.querySelector('.feed-card__menu-dropdown')?.remove();
    }

    return article;
  }
}
