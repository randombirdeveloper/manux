export class DiscoveryFeedFetcher {
  constructor(controller) {
    this.controller = controller;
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

    const signal = options.signal || (options.isListFetch ? this.controller.fetchAbortController?.signal : this.controller.lifecycleAbortController.signal);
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
    if (this.controller.isLoading) return;
    if (!this.controller.nextCursor && this.controller.container.querySelectorAll('.feed-card').length > 0 && !expectedRequestId) return;

    const reqId = expectedRequestId || ++this.controller.currentRequestId;
    if (expectedRequestId && reqId !== this.controller.currentRequestId) return;
    this.controller.currentRequestId = reqId;

    this.controller.isLoading = true;
    this.controller.setFeedState('loading');

    try {
      const endpoint = this.controller.container?.getAttribute('data-endpoint')
        || window.__appConfig?.api?.feedDiscover
        || '/api/v1/feed/discover';
      if (!endpoint) {
        throw new Error(window.ForumFeedI18n?.error_load || 'feeds.endpoint_missing');
      }

      const url = new URL(endpoint, window.location.origin);
      if (this.controller.nextCursor) {
        url.searchParams.set('cursor', this.controller.nextCursor);
      }
      url.searchParams.set('limit', '20');
      if (this.controller.source) {
        url.searchParams.set('source', this.controller.source);
      }
      if (this.controller.sort) {
        url.searchParams.set('sort', this.controller.sort);
      }
      if (this.controller.sessionId) {
        url.searchParams.set('session_id', this.controller.sessionId);
      }

      const data = await this.request(url.toString(), {
        isListFetch: true,
        signal: this.controller.fetchAbortController.signal,
      });

      if (reqId !== this.controller.currentRequestId) return;

      const items = data.items || [];
      if (data.session_id) {
        this.controller.sessionId = data.session_id;
        this.controller.container.setAttribute('data-session-id', this.controller.sessionId);
      }

      this.controller.appendCards(items);

      this.controller.nextCursor = data.next_cursor || null;
      this.controller.hasMore = Boolean(data.has_more);
      this.controller.preferenceVersion = Number(data.preference_version || this.controller.preferenceVersion);
      this.controller.learnFromBehavior = Boolean(data.learn_from_behavior);

      this.controller.container.setAttribute('data-next-cursor', this.controller.nextCursor || '');
      this.controller.container.setAttribute('data-has-more', this.controller.hasMore ? '1' : '0');

      const cardCount = this.controller.container.querySelectorAll('.feed-card').length;
      if (cardCount === 0) {
        this.controller.setFeedState('empty');
      } else if (this.controller.hasMore) {
        this.controller.setFeedState('ready');
      } else {
        this.controller.setFeedState('exhausted');
      }
    } catch (err) {
      if (reqId !== this.controller.currentRequestId || err?.name === 'AbortError') return;

      if (err?.status === 409) {
        try {
          sessionStorage.removeItem(this.controller.storageKey);
        } catch (_) {}
        if (window.Swal) {
          window.Swal.fire({
            icon: 'info',
            text: window.ForumFeedI18n?.session_expired || err?.message || '',
            confirmButtonText: window.ForumFeedI18n?.retry || '',
          }).then(() => {
            this.controller.resetAndReload();
          });
        } else {
          this.controller.resetAndReload();
        }
        return;
      }

      this.controller.setFeedState('error', err);
      this.showError(err?.message);
    } finally {
      if (reqId === this.controller.currentRequestId) {
        this.controller.isLoading = false;
      }
    }
  }
}
