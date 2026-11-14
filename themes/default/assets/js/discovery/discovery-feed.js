import { DiscoveryCardRenderer } from './DiscoveryCardRenderer.js';
import { DiscoveryPreferencesModal } from './DiscoveryPreferencesModal.js';
import { DiscoveryFeedbackManager } from './DiscoveryFeedbackManager.js';
import { DiscoveryTelemetry } from './DiscoveryTelemetry.js';
import { DiscoveryStatePersistence } from './DiscoveryStatePersistence.js';
import { DiscoveryControls } from './DiscoveryControls.js';
import { DiscoveryFeedFetcher } from './DiscoveryFeedFetcher.js';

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

    this.cardRenderer = new DiscoveryCardRenderer(this);
    this.preferencesModal = new DiscoveryPreferencesModal(this);
    this.feedbackManager = new DiscoveryFeedbackManager(this);
    this.telemetry = new DiscoveryTelemetry(this);
    this.persistence = new DiscoveryStatePersistence(this);
    this.controls = new DiscoveryControls(this);
    this.fetcher = new DiscoveryFeedFetcher(this);

    this.init();
  }

  init() {
    this.restoreScrollState();
    this.controls.setup();
    this.setupInfiniteScroll();
    this.telemetry.setup();
    this.feedbackManager.setup();
    this.preferencesModal.setup();
    this.setupRefresh();

    this.beforeUnloadHandler = () => this.flushTelemetry(true);
    window.addEventListener('beforeunload', this.beforeUnloadHandler);

    if (this.container.querySelectorAll('.feed-card').length === 0) {
      this.setFeedState('empty');
    } else if (this.hasMore) {
      this.setFeedState('ready');
    } else {
      this.setFeedState('exhausted');
    }
  }

  setSource(newSource) {
    this.controls.setSource(newSource);
  }

  setSort(newSort) {
    this.controls.setSort(newSort);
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
      this.cardRenderer.renderEmptyState();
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
        this.cardRenderer.renderErrorState(meta);
      }
    }
  }

  async request(url, options = {}) {
    return this.fetcher.request(url, options);
  }

  async loadNextPage(expectedRequestId = null) {
    return this.fetcher.loadNextPage(expectedRequestId);
  }

  appendCards(items) {
    this.cardRenderer.appendCards(items);
  }

  observeCardTelemetry(cardEl) {
    this.telemetry.observeCard(cardEl);
  }

  flushTelemetry(useBeacon = false) {
    return this.telemetry.flushTelemetry(useBeacon);
  }

  showError(message) {
    this.fetcher.showError(message);
  }

  sendFeedback(action, targetType, targetId, cardEl) {
    return this.feedbackManager.sendFeedback(action, targetType, targetId, cardEl);
  }

  formatPercent(val) {
    const num = Math.round(Number(val) * 100);
    const loc = String(this.locale || 'tr').toLowerCase();
    if (loc.startsWith('tr')) {
      return `%${num}`;
    }
    return `${num}%`;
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
    this.persistence.saveScrollState();
  }

  restoreScrollState() {
    this.persistence.restoreScrollState();
  }

  destroy() {
    if (this.destroyed) return;
    this.destroyed = true;
    this.lifecycleAbortController.abort();
    if (this.fetchAbortController) {
      this.fetchAbortController.abort();
    }
    this.telemetry.destroy();
    this.feedbackManager.destroy();
    this.controls.destroy();
    this.visibleTimers.forEach((timer) => window.clearTimeout(timer));
    this.visibleTimers.clear();
    this.removalTimers.forEach((timer) => window.clearTimeout(timer));
    this.removalTimers.clear();
    if (this.beforeUnloadHandler) window.removeEventListener('beforeunload', this.beforeUnloadHandler);
    if (this.loadMoreBtn && this.loadMoreHandler) this.loadMoreBtn.removeEventListener('click', this.loadMoreHandler);
    if (this.refreshBtn && this.refreshHandler) this.refreshBtn.removeEventListener('click', this.refreshHandler);
    if (this.container) delete this.container.dataset.feedBound;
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

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initDiscoveryFeed());
  } else {
    initDiscoveryFeed();
  }

  document.addEventListener('htmx:after:swap', (e) => {
    initDiscoveryFeed(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:before:swap', () => {
    window.discoveryFeedController?.destroy();
  });
}
