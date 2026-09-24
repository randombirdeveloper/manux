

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

    this.isLoading = false;
    this.autoLoadCount = 0;
    this.maxAutoLoads = 3;

    this.pendingTelemetryEvents = [];
    this.visibleTimers = new Map();

    if (this.container?.dataset?.i18n) {
      try {
        window.ForumFeedI18n = Object.assign({}, window.ForumFeedI18n || {}, JSON.parse(this.container.dataset.i18n));
      } catch (_) {}
    }

    this.init();
  }

  init() {
    this.setupInfiniteScroll();
    this.setupTelemetry();
    this.setupCardActions();
    this.setupPreferencesModal();
    this.setupRefresh();
    this.restoreScrollState();

    window.addEventListener('beforeunload', () => this.flushTelemetry(true));
  }

  setupInfiniteScroll() {
    if (!this.sentinel || !window.IntersectionObserver) return;

    this.scrollObserver = new IntersectionObserver((entries) => {
      const entry = entries[0];
      if (entry.isIntersecting && this.hasMore && !this.isLoading) {
        if (this.autoLoadCount < this.maxAutoLoads) {
          this.loadNextPage();
        } else {
          if (this.paginationBox) {
            this.paginationBox.removeAttribute('hidden');
          }
        }
      }
    }, { rootMargin: '300px 0px' });

    this.scrollObserver.observe(this.sentinel);

    if (this.loadMoreBtn) {
      this.loadMoreBtn.addEventListener('click', () => {
        this.loadNextPage();
      });
    }
  }

  async loadNextPage() {
    if (this.isLoading || !this.nextCursor) return;

    this.isLoading = true;
    if (this.loadingIndicator) this.loadingIndicator.removeAttribute('hidden');

    try {
      const endpoint = window.__appConfig?.api?.feedDiscover || '';
      if (!endpoint) return;
      const url = new URL(endpoint, window.location.origin);
      url.searchParams.set('cursor', this.nextCursor);
      url.searchParams.set('limit', '20');
      if (this.sessionId) {
        url.searchParams.set('session_id', this.sessionId);
      }

      const res = await fetch(url.toString(), {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        }
      });

      if (!res.ok) {
        throw new Error(window.ForumFeedI18n?.error_load || '');
      }

      const json = await res.json();
      const data = json.data || json;

      const items = data.items || [];
      this.nextCursor = data.next_cursor || null;
      this.hasMore = Boolean(data.has_more);
      this.autoLoadCount++;

      this.container.setAttribute('data-next-cursor', this.nextCursor || '');
      this.container.setAttribute('data-has-more', this.hasMore ? '1' : '0');

      this.appendCards(items);

      if (!this.hasMore) {
        if (this.scrollObserver && this.sentinel) {
          this.scrollObserver.unobserve(this.sentinel);
        }
        if (this.paginationBox) {
          this.paginationBox.setAttribute('hidden', '');
        }
      }
    } catch (err) {
      console.error('Akış yükleme hatası:', err);
    } finally {
      this.isLoading = false;
      if (this.loadingIndicator) this.loadingIndicator.setAttribute('hidden', '');
    }
  }

  appendCards(items) {
    if (!items || items.length === 0) return;

    const fragment = document.createDocumentFragment();
    items.forEach((card) => {
      const cardEl = this.createCardElement(card);
      fragment.appendChild(cardEl);
      this.observeCardTelemetry(cardEl);
    });

    this.container.appendChild(fragment);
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

    const article = document.createElement('article');
    article.className = `feed-card ${isDiscovery ? 'feed-card--discovery' : ''}`;
    article.setAttribute('data-thread-id', card.thread_id);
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
            <button type="button" class="feed-card__menu-btn" aria-label="${this.escape(contentOptions)}" data-menu-toggle>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>
            </button>
            <div class="feed-card__menu-popover" hidden>
              <button type="button" class="feed-card__menu-item" data-action="not_interested" data-thread-id="${card.thread_id}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                ${this.escape(notInterested)}
              </button>
              <button type="button" class="feed-card__menu-item" data-action="hide" data-thread-id="${card.thread_id}">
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

    return article;
  }

  setupTelemetry() {
    if (!window.IntersectionObserver) return;

    this.telemetryObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        const threadId = entry.target.getAttribute('data-thread-id');
        if (!threadId) return;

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

    setInterval(() => this.flushTelemetry(), 5000);
  }

  observeCardTelemetry(cardEl) {
    if (this.telemetryObserver) {
      this.telemetryObserver.observe(cardEl);
    }
  }

  queueTelemetryEvent(event) {
    this.pendingTelemetryEvents.push(event);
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
    if (useBeacon && navigator.sendBeacon) {
      navigator.sendBeacon(eventsEndpoint, payload);
      return;
    }

    try {
      await fetch(eventsEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: payload,
      });
    } catch (e) {
      if (!useBeacon) {
        this.pendingTelemetryEvents.unshift(...events);
      }
    }
  }

  setupCardActions() {
    document.addEventListener('click', (e) => {
      const toggle = e.target.closest('[data-menu-toggle]');
      if (toggle) {
        e.preventDefault();
        e.stopPropagation();
        const popover = toggle.nextElementSibling;
        if (popover) {
          const isHidden = popover.hasAttribute('hidden');
          document.querySelectorAll('.feed-card__menu-popover').forEach((p) => p.setAttribute('hidden', ''));
          if (isHidden) {
            popover.removeAttribute('hidden');
          }
        }
        return;
      }

      if (!e.target.closest('.feed-card__menu-dropdown')) {
        document.querySelectorAll('.feed-card__menu-popover').forEach((p) => p.setAttribute('hidden', ''));
      }

      const actionBtn = e.target.closest('.feed-card__menu-item');
      if (actionBtn) {
        e.preventDefault();
        const action = actionBtn.getAttribute('data-action');
        const targetType = actionBtn.getAttribute('data-target-type') || 'thread';
        const targetId = parseInt(actionBtn.getAttribute('data-target-id') || actionBtn.getAttribute('data-thread-id') || '0', 10);
        const card = actionBtn.closest('.feed-card');

        this.sendFeedback(action, targetType, targetId, card);
      }

      const link = e.target.closest('.feed-card__title-link, .feed-card__read-btn');
      if (link) {
        this.saveScrollState();
      }
    });
  }

  async sendFeedback(action, targetType, targetId, cardEl) {
    try {
      if (cardEl) {
        cardEl.style.transition = 'opacity 0.3s ease, transform 0.3s ease, max-height 0.3s ease';
        cardEl.style.opacity = '0';
        cardEl.style.transform = 'scale(0.95)';
        setTimeout(() => cardEl.remove(), 300);
      }

      const feedbackEndpoint = window.__appConfig?.api?.feedFeedback || '';
      if (!feedbackEndpoint) return;
      await fetch(feedbackEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ action, target_type: targetType, target_id: targetId }),
      });
    } catch (err) {
      console.error('Geri bildirim gönderilemedi:', err);
    }
  }

  setupPreferencesModal() {
    const openBtn = document.getElementById('feed-open-preferences-btn');
    const modal = document.getElementById('feed-preferences-modal');
    const form = document.getElementById('feed-preferences-form');
    const ratioInput = document.getElementById('feed-pref-ratio');
    const ratioVal = document.getElementById('feed-ratio-value');
    const resetBtn = document.getElementById('feed-reset-learning-btn');

    if (!modal) return;

    const openModal = async () => {
      modal.removeAttribute('hidden');
      modal.setAttribute('aria-hidden', 'false');

      try {
        const prefEndpoint = window.__appConfig?.api?.userFeedPreferences || '';
        if (!prefEndpoint) return;
        const res = await fetch(prefEndpoint, { headers: { 'Accept': 'application/json' } });
        if (res.ok) {
          const json = await res.json();
          const p = json.data || json;
          if (ratioInput) ratioInput.value = p.discovery_ratio || 0.30;
          if (ratioVal) ratioVal.textContent = `%${Math.round((p.discovery_ratio || 0.30) * 100)}`;
          const learnCheckbox = document.getElementById('feed-pref-learn');
          if (learnCheckbox) learnCheckbox.checked = Boolean(p.learn_from_behavior);
        }
      } catch (e) {}
    };

    const closeModal = () => {
      modal.setAttribute('hidden', '');
      modal.setAttribute('aria-hidden', 'true');
    };

    if (openBtn) openBtn.addEventListener('click', openModal);

    modal.querySelectorAll('[data-modal-close]').forEach((el) => {
      el.addEventListener('click', closeModal);
    });

    if (ratioInput && ratioVal) {
      ratioInput.addEventListener('input', () => {
        ratioVal.textContent = `%${Math.round(parseFloat(ratioInput.value) * 100)}`;
      });
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const discoveryRatio = parseFloat(ratioInput?.value || '0.30');
        const learnCheckbox = document.getElementById('feed-pref-learn');
        const learnFromBehavior = learnCheckbox ? learnCheckbox.checked : true;

        try {
          const prefEndpoint = window.__appConfig?.api?.userFeedPreferences || '';
          if (!prefEndpoint) return;
          await fetch(prefEndpoint, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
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
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', async () => {
        if (window.Swal) {
          const confirmResult = await window.Swal.fire({
            icon: 'question',
            text: window.ForumFeedI18n?.confirm_reset || '',
            showCancelButton: true,
            confirmButtonText: window.ForumFeedI18n?.confirm || resetBtn.dataset?.confirmYes || '',
            cancelButtonText: window.ForumFeedI18n?.cancel || resetBtn.dataset?.confirmNo || '',
          });
          if (!confirmResult.isConfirmed) return;
        }
        try {
          const resetEndpoint = window.__appConfig?.api?.userFeedReset || '';
          if (!resetEndpoint) return;
          await fetch(resetEndpoint, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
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
      });
    }
  }

  setupRefresh() {
    if (this.refreshBtn) {
      this.refreshBtn.addEventListener('click', () => {
        sessionStorage.removeItem('discovery_feed_state');
        window.location.reload();
      });
    }
  }

  saveScrollState() {
    const state = {
      scrollY: window.scrollY,
      html: this.container.innerHTML,
      nextCursor: this.nextCursor,
      hasMore: this.hasMore,
      sessionId: this.sessionId,
      autoLoadCount: this.autoLoadCount,
    };
    sessionStorage.setItem('discovery_feed_state', JSON.stringify(state));
  }

  restoreScrollState() {
    const raw = sessionStorage.getItem('discovery_feed_state');
    if (!raw) return;

    try {
      const state = JSON.parse(raw);
      sessionStorage.removeItem('discovery_feed_state');

      if (state.html && state.scrollY > 0) {
        this.container.innerHTML = state.html;
        this.nextCursor = state.nextCursor;
        this.hasMore = state.hasMore;
        this.sessionId = state.sessionId;
        this.autoLoadCount = state.autoLoadCount || 0;

        window.scrollTo({ top: state.scrollY, behavior: 'instant' });

        this.container.querySelectorAll('.feed-card').forEach((card) => {
          this.observeCardTelemetry(card);
        });
      }
    } catch (e) {}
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
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initDiscoveryFeed());
} else {
  initDiscoveryFeed();
}

document.addEventListener('htmx:afterSwap', (e) => {
  initDiscoveryFeed(e.target instanceof Element ? e.target : document);
});
