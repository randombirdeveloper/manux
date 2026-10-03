class DiscoveryFeedController {
  constructor() {
    this.container = document.getElementById('discovery-feed-container');
    if (!this.container || this.container.dataset.feedBound === 'true') return;
    this.container.dataset.feedBound = 'true';

    this.sentinel = document.getElementById('feed-scroll-sentinel');
    this.loadingIndicator = document.getElementById('feed-loading-indicator');
    this.paginationBox = document.getElementById('feed-pagination-box');
    this.loadMoreBtn = document.getElementById('feed-load-more-btn');
    this.refreshBtn = document.getElementById('feed-refresh-btn');

    this.nextCursor = this.container.getAttribute('data-next-cursor') || null;
    this.hasMore = this.container.getAttribute('data-has-more') === '1';
    this.sessionId = this.container.getAttribute('data-session-id') || '';
    this.userId = parseInt(this.container.getAttribute('data-user-id') || '0', 10);
    this.preferenceVersion = parseInt(this.container.getAttribute('data-preference-version') || '1', 10);
    this.learnFromBehavior = this.container.getAttribute('data-learn-from-behavior') === '1';
    this.tenantId = this.container.getAttribute('data-tenant-id') || 'default';
    this.locale = this.container.getAttribute('data-locale') || document.documentElement.lang || 'tr';
    this.storageKey = 'discovery_feed_state';

    this.lifecycleAbortController = new AbortController();
    this.abortController = this.lifecycleAbortController;
    this.fetchAbortController = new AbortController();
    this.destroyed = false;

    this.isLoading = false;
    this.currentRequestId = 0;
    this.feedState = 'ready';

    this.pendingTelemetryEvents = [];
    this.visibleTimers = new Map();
    this.removalTimers = new Set();

    if (this.container?.dataset?.i18n) {
      try {
        window.ForumFeedI18n = Object.assign({}, window.ForumFeedI18n || {}, JSON.parse(this.container.dataset.i18n));
      } catch (_) {}
    }

    this.source = this.container.getAttribute('data-source') || 'all';
    this.sort = this.container.getAttribute('data-sort') || 'for_you';
    this.endNote = document.getElementById('feed-end-note');
    this.tabButtons = [];
    this.sortButtons = [];

    this.init();
  }

  init() {
    this.restoreScrollState();
    this.setupControls();
    this.setupInfiniteScroll();
    this.setupTelemetry();
    this.setupCardActions();
    this.setupPreferencesModal();
    this.setupRefresh();

    this.beforeUnloadHandler = () => this.flushTelemetry(true);
    window.addEventListener('beforeunload', this.beforeUnloadHandler);

    this.popstateHandler = () => this.handlePopState();
    window.addEventListener('popstate', this.popstateHandler);

    if (this.container.querySelectorAll('.feed-card').length === 0) {
      this.setFeedState('empty');
    } else if (this.hasMore) {
      this.setFeedState('ready');
    } else {
      this.setFeedState('exhausted');
    }
  }

  setupControls() {
    this.tabButtons = Array.from(document.querySelectorAll('.discovery-tab'));
    this.sortButtons = Array.from(document.querySelectorAll('.discovery-sort-btn'));

    this.tabClickHandler = (e) => {
      const btn = e.target.closest('.discovery-tab');
      if (!btn) return;
      const newSource = btn.getAttribute('data-source') || 'all';
      if (newSource === this.source) return;
      this.setSource(newSource);
    };

    this.sortClickHandler = (e) => {
      const btn = e.target.closest('.discovery-sort-btn');
      if (!btn) return;
      const newSort = btn.getAttribute('data-sort') || 'for_you';
      if (newSort === this.sort) return;
      this.setSort(newSort);
    };

    this.tabButtons.forEach((btn) => btn.addEventListener('click', this.tabClickHandler));
    this.sortButtons.forEach((btn) => btn.addEventListener('click', this.sortClickHandler));
  }

  handlePopState() {
    try {
      const url = new URL(window.location.href);
      const newSource = url.searchParams.get('source') || 'all';
      const newSort = url.searchParams.get('sort') || 'for_you';
      if (newSource !== this.source || newSort !== this.sort) {
        this.source = newSource;
        this.sort = newSort;
        this.container.setAttribute('data-source', newSource);
        this.container.setAttribute('data-sort', newSort);
        this.tabButtons.forEach((b) => {
          const active = b.getAttribute('data-source') === newSource;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        this.sortButtons.forEach((b) => {
          const active = b.getAttribute('data-sort') === newSort;
          b.classList.toggle('is-active', active);
        });
        this.resetAndReload();
      }
    } catch (_) {}
  }

  setSource(newSource) {
    this.source = newSource;
    this.container.setAttribute('data-source', newSource);
    this.tabButtons.forEach((b) => {
      const active = b.getAttribute('data-source') === newSource;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    this.updateUrlParams({ source: newSource });
    this.resetAndReload();
  }

  setSort(newSort) {
    this.sort = newSort;
    this.container.setAttribute('data-sort', newSort);
    this.sortButtons.forEach((b) => {
      const active = b.getAttribute('data-sort') === newSort;
      b.classList.toggle('is-active', active);
    });
    this.updateUrlParams({ sort: newSort });
    this.resetAndReload();
  }

  updateUrlParams(params) {
    if (typeof window === 'undefined' || !window.history?.pushState) return;
    try {
      const url = new URL(window.location.href);
      Object.entries(params).forEach(([k, v]) => {
        if (v) url.searchParams.set(k, v);
        else url.searchParams.delete(k);
      });
      url.searchParams.delete('cursor');
      url.searchParams.delete('session_id');
      window.history.pushState({}, '', url.toString());
    } catch (_) {}
  }

  async resetAndReload() {
    if (this.fetchAbortController) {
      this.fetchAbortController.abort();
    }
    this.fetchAbortController = new AbortController();
    this.isLoading = false;

    const reqId = ++this.currentRequestId;
    this.nextCursor = null;
    this.hasMore = true;
    this.sessionId = '';
    this.container.setAttribute('data-next-cursor', '');
    this.container.setAttribute('data-has-more', '1');
    this.container.innerHTML = '';

    this.setFeedState('loading');
    await this.loadNextPage(reqId);
  }

  setupInfiniteScroll() {
    if (this.loadMoreBtn) {
      this.loadMoreHandler = () => this.loadNextPage();
      this.loadMoreBtn.addEventListener('click', this.loadMoreHandler);
    }

    if (this.paginationBox && this.hasMore) {
      this.paginationBox.removeAttribute('hidden');
    }
    if (this.loadMoreBtn && this.hasMore) {
      this.loadMoreBtn.removeAttribute('hidden');
      this.loadMoreBtn.disabled = false;
    }
  }

  setFeedState(state, meta = null) {
    this.feedState = state;
    if (state === 'loading') {
      if (this.loadingIndicator) this.loadingIndicator.removeAttribute('hidden');
      if (this.loadMoreBtn) this.loadMoreBtn.disabled = true;
      if (this.endNote) this.endNote.setAttribute('hidden', '');
    } else if (state === 'ready') {
      if (this.loadingIndicator) this.loadingIndicator.setAttribute('hidden', '');
      if (this.paginationBox) this.paginationBox.removeAttribute('hidden');
      if (this.loadMoreBtn) {
        this.loadMoreBtn.removeAttribute('hidden');
        this.loadMoreBtn.disabled = false;
      }
      if (this.endNote) this.endNote.setAttribute('hidden', '');
    } else if (state === 'empty') {
      if (this.loadingIndicator) this.loadingIndicator.setAttribute('hidden', '');
      if (this.paginationBox) this.paginationBox.setAttribute('hidden', '');
      if (this.loadMoreBtn) {
        this.loadMoreBtn.setAttribute('hidden', '');
        this.loadMoreBtn.disabled = false;
      }
      if (this.endNote) this.endNote.setAttribute('hidden', '');
      this.renderEmptyState();
    } else if (state === 'exhausted') {
      if (this.loadingIndicator) this.loadingIndicator.setAttribute('hidden', '');
      if (this.paginationBox) this.paginationBox.removeAttribute('hidden');
      if (this.loadMoreBtn) {
        this.loadMoreBtn.setAttribute('hidden', '');
        this.loadMoreBtn.disabled = false;
      }
      if (this.endNote && this.container.querySelectorAll('.feed-card').length > 0) {
        this.endNote.removeAttribute('hidden');
      }
    } else if (state === 'error') {
      if (this.loadingIndicator) this.loadingIndicator.setAttribute('hidden', '');
      if (this.loadMoreBtn) this.loadMoreBtn.disabled = false;
      if (this.container.querySelectorAll('.feed-card').length === 0) {
        this.renderErrorState(meta);
      }
    }
  }

  csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  async request(url, options = {}) {
    const method = String(options.method || 'GET').toUpperCase();
    const headers = Object.assign({
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    }, options.headers || {});
    if (!['GET', 'HEAD'].includes(method)) {
      const token = this.csrfToken();
      if (token) headers['X-CSRF-Token'] = token;
    }

    const signal = options.signal || (options.isListFetch ? this.fetchAbortController?.signal : this.lifecycleAbortController.signal);
    const fetchOptions = Object.assign({}, options, { headers });
    if (signal) {
      fetchOptions.signal = signal;
    }

    const response = await fetch(url, fetchOptions);
    let payload = {};
    try {
      payload = await response.json();
    } catch (_) {
      payload = {};
    }
    if (!response.ok) {
      const error = new Error(payload.message || payload.error || window.ForumFeedI18n?.error_load || '');
      error.status = response.status;
      throw error;
    }
    return payload.data || payload;
  }

  showError(message) {
    if (window.Swal) {
      window.Swal.fire({ icon: 'error', text: message || window.ForumFeedI18n?.error_load || '' });
    }
  }

  async loadNextPage(expectedRequestId = null) {
    if (this.isLoading) return;
    if (!this.nextCursor && this.container.querySelectorAll('.feed-card').length > 0 && !expectedRequestId) return;

    const reqId = expectedRequestId || ++this.currentRequestId;
    if (expectedRequestId && reqId !== this.currentRequestId) return;
    this.currentRequestId = reqId;

    this.isLoading = true;
    this.setFeedState('loading');

    try {
      const endpoint = window.__appConfig?.api?.feedDiscover || '';
      if (!endpoint) {
        throw new Error(window.ForumFeedI18n?.error_load || 'feeds.endpoint_missing');
      }

      const url = new URL(endpoint, window.location.origin);
      if (this.nextCursor) {
        url.searchParams.set('cursor', this.nextCursor);
      }
      url.searchParams.set('limit', '20');
      if (this.source) {
        url.searchParams.set('source', this.source);
      }
      if (this.sort) {
        url.searchParams.set('sort', this.sort);
      }
      if (this.sessionId) {
        url.searchParams.set('session_id', this.sessionId);
      }

      const data = await this.request(url.toString(), {
        isListFetch: true,
        signal: this.fetchAbortController.signal,
      });

      if (reqId !== this.currentRequestId) return;

      const items = data.items || [];
      if (data.session_id) {
        this.sessionId = data.session_id;
        this.container.setAttribute('data-session-id', this.sessionId);
      }

      this.appendCards(items);

      this.nextCursor = data.next_cursor || null;
      this.hasMore = Boolean(data.has_more);
      this.preferenceVersion = Number(data.preference_version || this.preferenceVersion);
      this.learnFromBehavior = Boolean(data.learn_from_behavior);

      this.container.setAttribute('data-next-cursor', this.nextCursor || '');
      this.container.setAttribute('data-has-more', this.hasMore ? '1' : '0');

      const cardCount = this.container.querySelectorAll('.feed-card').length;
      if (cardCount === 0) {
        this.setFeedState('empty');
      } else if (this.hasMore) {
        this.setFeedState('ready');
      } else {
        this.setFeedState('exhausted');
      }
    } catch (err) {
      if (reqId !== this.currentRequestId || err?.name === 'AbortError') return;

      if (err?.status === 409) {
        try {
          sessionStorage.removeItem(this.storageKey);
        } catch (_) {}
        if (window.Swal) {
          window.Swal.fire({
            icon: 'info',
            text: window.ForumFeedI18n?.session_expired || err?.message || '',
            confirmButtonText: window.ForumFeedI18n?.retry || '',
          }).then(() => {
            this.resetAndReload();
          });
        } else {
          this.resetAndReload();
        }
        return;
      }

      this.setFeedState('error', err);
      this.showError(err?.message);
    } finally {
      if (reqId === this.currentRequestId) {
        this.isLoading = false;
      }
    }
  }

  appendCards(items) {
    if (!items || items.length === 0) {
      if (this.container.querySelectorAll('.feed-card').length === 0) {
        this.setFeedState('empty');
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
        this.observeCardTelemetry(cardEl);
      }
    });

    this.container.querySelector('#feed-empty-state')?.remove();
    this.container.querySelector('#feed-error-state')?.remove();
    this.container.appendChild(fragment);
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
        this.resetAndReload();
      }, { signal: this.lifecycleAbortController.signal });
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

    if (this.userId <= 0) {
      article.querySelector('.feed-card__menu-dropdown')?.remove();
    }

    return article;
  }

  setupTelemetry() {
    if (this.userId <= 0 || !this.learnFromBehavior || !window.IntersectionObserver) return;

    this.telemetryObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        const threadId = entry.target.getAttribute('data-thread-id');
        if (!threadId || threadId === '0') return;

        if (entry.isIntersecting && !document.hidden) {
          if (!this.visibleTimers.has(threadId)) {
            const timer = setTimeout(() => {
              this.queueTelemetryEvent({
                event_type: 'impression',
                thread_id: parseInt(threadId, 10),
              });
              this.visibleTimers.delete(threadId);
            }, 1000);
            this.visibleTimers.set(threadId, timer);
          }
        } else {
          if (this.visibleTimers.has(threadId)) {
            clearTimeout(this.visibleTimers.get(threadId));
            this.visibleTimers.delete(threadId);
          }
        }
      });
    }, { threshold: 0.5 });

    this.container.querySelectorAll('.feed-card').forEach((card) => {
      this.observeCardTelemetry(card);
    });

    this.telemetryInterval = window.setInterval(() => this.flushTelemetry(), 5000);
  }

  observeCardTelemetry(cardEl) {
    if (this.telemetryObserver) {
      this.telemetryObserver.observe(cardEl);
    }
  }

  queueTelemetryEvent(event) {
    this.pendingTelemetryEvents.push(event);
    if (this.pendingTelemetryEvents.length > 100) {
      this.pendingTelemetryEvents.splice(0, this.pendingTelemetryEvents.length - 100);
    }
    if (this.pendingTelemetryEvents.length >= 10) {
      this.flushTelemetry();
    }
  }

  async flushTelemetry(useBeacon = false) {
    if (this.pendingTelemetryEvents.length === 0) return;

    const events = this.pendingTelemetryEvents.splice(0, 20);
    const payload = JSON.stringify({ events });

    const eventsEndpoint = window.__appConfig?.api?.feedEvents || '';
    if (!eventsEndpoint) return;
    try {
      await this.request(eventsEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: payload,
        keepalive: useBeacon,
      });
    } catch (e) {
      if (!useBeacon) {
        this.pendingTelemetryEvents.unshift(...events);
      }
    }
  }

  setupCardActions() {
    this.cardClickHandler = (e) => {
      const toggle = e.target.closest('[data-menu-toggle]');
      if (toggle) {
        e.preventDefault();
        e.stopPropagation();
        const popover = toggle.nextElementSibling;
        if (popover) {
          const isHidden = popover.hasAttribute('hidden');
          document.querySelectorAll('.feed-card__menu-popover').forEach((p) => {
            p.setAttribute('hidden', '');
            p.previousElementSibling?.setAttribute('aria-expanded', 'false');
          });
          if (isHidden) {
            popover.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
          }
        }
        return;
      }

      if (!e.target.closest('.feed-card__menu-dropdown')) {
        document.querySelectorAll('.feed-card__menu-popover').forEach((p) => {
          p.setAttribute('hidden', '');
          p.previousElementSibling?.setAttribute('aria-expanded', 'false');
        });
      }

      const actionBtn = e.target.closest('.feed-card__menu-item');
      if (actionBtn) {
        e.preventDefault();
        const action = actionBtn.getAttribute('data-action');
        const targetType = actionBtn.getAttribute('data-target-type') || actionBtn.getAttribute('data-content-type') || 'thread';
        const targetId = parseInt(actionBtn.getAttribute('data-target-id') || actionBtn.getAttribute('data-content-id') || actionBtn.getAttribute('data-thread-id') || '0', 10);
        const card = actionBtn.closest('.feed-card');

        this.sendFeedback(action, targetType, targetId, card);
      }

      const link = e.target.closest('.feed-card__title-link, .feed-card__read-btn');
      if (link) {
        this.saveScrollState();
      }
    };
    document.addEventListener('click', this.cardClickHandler, { signal: this.lifecycleAbortController.signal });
  }

  async sendFeedback(action, targetType, targetId, cardEl) {
    try {
      const feedbackEndpoint = window.__appConfig?.api?.feedFeedback || '';
      if (!feedbackEndpoint) return;
      await this.request(feedbackEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action, target_type: targetType, target_id: targetId }),
      });
      this.preferenceVersion++;
      const selector = targetType === 'category'
        ? `[data-category-id="${targetId}"]`
        : targetType === 'author'
          ? `[data-author-id="${targetId}"]`
          : targetType === 'blog'
            ? `[data-content-type="blog"][data-content-id="${targetId}"]`
            : `[data-thread-id="${targetId}"]`;
      this.container.querySelectorAll(selector).forEach((card) => {
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        card.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        const timer = window.setTimeout(() => {
          card.remove();
          this.removalTimers.delete(timer);
          if (this.container.querySelectorAll('.feed-card').length === 0) {
            this.setFeedState('empty');
          }
        }, 300);
        this.removalTimers.add(timer);
      });
    } catch (err) {
      if (err?.name !== 'AbortError') {
        this.showError(window.ForumFeedI18n?.feedback_error || err?.message);
      }
    }
  }

  formatPercent(val) {
    const num = Math.round(Number(val) * 100);
    const loc = String(this.locale || 'tr').toLowerCase();
    if (loc.startsWith('tr')) {
      return `%${num}`;
    }
    return `${num}%`;
  }

  setupPreferencesModal() {
    const openBtn = document.getElementById('feed-open-preferences-btn');
    const modal = document.getElementById('feed-preferences-modal');
    const form = document.getElementById('feed-preferences-form');
    const ratioInput = document.getElementById('feed-pref-ratio');
    const ratioVal = document.getElementById('feed-ratio-value');
    const ratioFill = document.getElementById('feed-ratio-fill') || modal?.querySelector('.feed-track-fill');
    const tickButtons = Array.from(modal?.querySelectorAll('.feed-slider-tick, .perf-slider-tick') || []);
    const resetBtn = document.getElementById('feed-reset-learning-btn');

    if (!modal) return;

    const updateSliderUI = (rawVal) => {
      const parsed = parseFloat(rawVal);
      if (isNaN(parsed)) return;
      const clamped = Math.max(0.10, Math.min(0.50, parsed));
      if (ratioInput && Math.abs(parseFloat(ratioInput.value) - clamped) > 0.001) {
        ratioInput.value = clamped.toFixed(2);
      }
      if (ratioVal) {
        ratioVal.textContent = this.formatPercent(clamped);
      }
      if (ratioFill) {
        const fillPct = Math.max(0, Math.min(100, Math.round(((clamped - 0.10) / 0.40) * 10000) / 100));
        ratioFill.style.width = `${fillPct}%`;
      }
      tickButtons.forEach((btn) => {
        const tickVal = parseFloat(btn.getAttribute('data-ratio-val'));
        btn.classList.toggle('active', !isNaN(tickVal) && Math.abs(tickVal - clamped) < 0.01);
      });
    };

    updateSliderUI(ratioInput?.value || 0.30);

    const openModal = async () => {
      modal.removeAttribute('hidden');
      modal.setAttribute('aria-hidden', 'false');
      modal.querySelector('button, input, [tabindex]:not([tabindex="-1"])')?.focus();

      try {
        const prefEndpoint = window.__appConfig?.api?.userFeedPreferences || '';
        if (prefEndpoint) {
          const p = await this.request(prefEndpoint);
          const ratio = typeof p.discovery_ratio === 'number' ? p.discovery_ratio : (ratioInput?.value || 0.30);
          updateSliderUI(ratio);
          const learnCheckbox = document.getElementById('feed-pref-learn');
          if (learnCheckbox && typeof p.learn_from_behavior !== 'undefined') {
            learnCheckbox.checked = Boolean(p.learn_from_behavior);
          }
        }
      } catch (e) {
        if (e?.name !== 'AbortError') this.showError(e?.message);
      }
    };

    const closeModal = () => {
      modal.setAttribute('hidden', '');
      modal.setAttribute('aria-hidden', 'true');
      openBtn?.focus();
    };

    if (openBtn) openBtn.addEventListener('click', openModal, { signal: this.lifecycleAbortController.signal });

    modal.querySelectorAll('[data-modal-close]').forEach((el) => {
      el.addEventListener('click', closeModal, { signal: this.lifecycleAbortController.signal });
    });

    modal.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closeModal();
        return;
      }
      if (event.key !== 'Tab') return;

      const focusable = Array.from(modal.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [href], [tabindex]:not([tabindex="-1"])'))
        .filter((element) => !element.hasAttribute('hidden'));
      if (focusable.length === 0) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }, { signal: this.lifecycleAbortController.signal });

    if (ratioInput) {
      ratioInput.addEventListener('input', (e) => {
        updateSliderUI(e.target.value);
      }, { signal: this.lifecycleAbortController.signal });

      ratioInput.addEventListener('change', (e) => {
        updateSliderUI(e.target.value);
      }, { signal: this.lifecycleAbortController.signal });
    }

    tickButtons.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const tickVal = btn.getAttribute('data-ratio-val');
        if (tickVal) {
          updateSliderUI(tickVal);
        }
      }, { signal: this.lifecycleAbortController.signal });
    });

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const discoveryRatio = parseFloat(ratioInput?.value || '0.30');
        const learnCheckbox = document.getElementById('feed-pref-learn');
        const learnFromBehavior = learnCheckbox ? learnCheckbox.checked : true;

        try {
          const prefEndpoint = window.__appConfig?.api?.userFeedPreferences || '';
          if (!prefEndpoint) return;
          await this.request(prefEndpoint, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              discovery_ratio: discoveryRatio,
              learn_from_behavior: learnFromBehavior,
            }),
          });
          closeModal();
          window.location.reload();
        } catch (err) {
          if (window.Swal) {
            window.Swal.fire({ icon: 'error', text: window.ForumFeedI18n?.save_error || '' });
          }
        }
      }, { signal: this.lifecycleAbortController.signal });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', async () => {
        if (window.Swal) {
          const confirmResult = await window.Swal.fire({
            icon: 'question',
            text: window.ForumFeedI18n?.confirm_reset || '',
            showCancelButton: true,
            confirmButtonText: window.ForumFeedI18n?.confirm || resetBtn.dataset?.confirmYes || 'Evet',
            cancelButtonText: window.ForumFeedI18n?.cancel || resetBtn.dataset?.confirmNo || 'İptal',
          });
          if (!confirmResult.isConfirmed) return;
        }
        try {
          const resetEndpoint = window.__appConfig?.api?.userFeedReset || '';
          if (!resetEndpoint) return;
          await this.request(resetEndpoint, {
            method: 'POST',
          });
          if (window.Swal) {
            await window.Swal.fire({
              icon: 'success',
              text: window.ForumFeedI18n?.reset_success || '',
              timer: 1200,
              showConfirmButton: false,
            });
          }
          closeModal();
          window.location.reload();
        } catch (err) {
          if (window.Swal) {
            window.Swal.fire({ icon: 'error', text: window.ForumFeedI18n?.reset_error || '' });
          }
        }
      }, { signal: this.lifecycleAbortController.signal });
    }
  }

  setupRefresh() {
    if (this.refreshBtn) {
      this.refreshHandler = () => {
        try {
          sessionStorage.removeItem(this.storageKey);
        } catch (_) {}
        window.location.reload();
      };
      this.refreshBtn.addEventListener('click', this.refreshHandler, { signal: this.lifecycleAbortController.signal });
    }
  }

  saveScrollState() {
    const state = {
      scrollY: window.scrollY,
      html: this.container.innerHTML,
      nextCursor: this.nextCursor,
      hasMore: this.hasMore,
      sessionId: this.sessionId,
      source: this.source,
      sort: this.sort,
      tenantId: this.tenantId,
      userId: this.userId,
      locale: this.locale,
      preferenceVersion: this.preferenceVersion,
      savedAt: Date.now(),
    };
    try {
      sessionStorage.setItem(this.storageKey, JSON.stringify(state));
    } catch (_) {}
  }

  restoreScrollState() {
    let raw = null;
    try {
      raw = sessionStorage.getItem(this.storageKey);
    } catch (_) {}
    if (!raw) return;

    try {
      const state = JSON.parse(raw);
      sessionStorage.removeItem(this.storageKey);

      const matchesContext = state.tenantId === this.tenantId
        && Number(state.userId) === this.userId
        && state.locale === this.locale
        && (state.source || 'all') === this.source
        && (state.sort || 'for_you') === this.sort
        && Number(state.preferenceVersion) === this.preferenceVersion
        && Number(state.savedAt) > Date.now() - (30 * 60 * 1000);
      if (!matchesContext) return;

      if (state.html && state.scrollY > 0) {
        this.container.innerHTML = state.html;
        this.nextCursor = state.nextCursor;
        this.hasMore = state.hasMore;
        this.sessionId = state.sessionId;

        window.scrollTo({ top: state.scrollY, behavior: 'instant' });
      }
    } catch (e) {}
  }

  destroy() {
    if (this.destroyed) return;
    this.destroyed = true;
    this.lifecycleAbortController.abort();
    if (this.fetchAbortController) {
      this.fetchAbortController.abort();
    }
    this.scrollObserver?.disconnect();
    this.telemetryObserver?.disconnect();
    if (this.telemetryInterval) window.clearInterval(this.telemetryInterval);
    this.visibleTimers.forEach((timer) => window.clearTimeout(timer));
    this.visibleTimers.clear();
    this.removalTimers.forEach((timer) => window.clearTimeout(timer));
    this.removalTimers.clear();
    if (this.tabClickHandler && this.tabButtons) {
      this.tabButtons.forEach((b) => b.removeEventListener('click', this.tabClickHandler));
    }
    if (this.sortClickHandler && this.sortButtons) {
      this.sortButtons.forEach((b) => b.removeEventListener('click', this.sortClickHandler));
    }
    if (this.cardClickHandler) document.removeEventListener('click', this.cardClickHandler);
    if (this.beforeUnloadHandler) window.removeEventListener('beforeunload', this.beforeUnloadHandler);
    if (this.popstateHandler) window.removeEventListener('popstate', this.popstateHandler);
    if (this.loadMoreBtn && this.loadMoreHandler) this.loadMoreBtn.removeEventListener('click', this.loadMoreHandler);
    if (this.refreshBtn && this.refreshHandler) this.refreshBtn.removeEventListener('click', this.refreshHandler);
    if (this.container) delete this.container.dataset.feedBound;
  }

  escape(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
}

export { DiscoveryFeedController };

function initDiscoveryFeed(root = document) {
  const container = root instanceof Element || root instanceof Document ? root : document;
  const feedEl = container.querySelector('#discovery-feed-container') || (container instanceof Element && container.matches('#discovery-feed-container') ? container : null);
  if (feedEl && feedEl.dataset.feedBound !== 'true') {
    window.discoveryFeedController = new DiscoveryFeedController();
  }
}

if (typeof window !== 'undefined') {
  window.initDiscoveryFeed = initDiscoveryFeed;
  if (window.PageModuleRegistry && typeof window.PageModuleRegistry.register === 'function') {
    window.PageModuleRegistry.register('discovery-feed', {
      mount: (ctx) => initDiscoveryFeed(ctx?.root || document),
      unmount: () => window.discoveryFeedController?.destroy(),
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initDiscoveryFeed());
} else {
  initDiscoveryFeed();
}

document.addEventListener('htmx:afterSwap', (e) => {
  initDiscoveryFeed(e.target instanceof Element ? e.target : document);
});

document.addEventListener('htmx:beforeSwap', () => {
  window.discoveryFeedController?.destroy();
});
