import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { routePath } from './routes.js';
import { DiscoveryFeedController } from '../../themes/default/assets/js/discovery/discovery-feed.js';

describe('Discovery Feed Frontend Controller', () => {
  beforeEach(() => {
    window.discoveryFeedController?.destroy();
    delete window.discoveryFeedController;
    sessionStorage.clear();
    delete window.__appConfig;
    document.head.innerHTML = '';
    document.body.innerHTML = `
      <div class="discovery-page__controls">
        <div class="discovery-page__tabs">
          <button type="button" class="discovery-tab is-active" data-source="all">Tümü</button>
          <button type="button" class="discovery-tab" data-source="forum">Forum</button>
          <button type="button" class="discovery-tab" data-source="blog">Blog</button>
        </div>
        <div class="discovery-page__sort-wrap">
          <button type="button" class="discovery-sort-btn is-active" data-sort="for_you">Sizin İçin</button>
          <button type="button" class="discovery-sort-btn" data-sort="latest">En Yeni</button>
          <button type="button" class="discovery-sort-btn" data-sort="popular">Popüler</button>
        </div>
      </div>
      <div id="discovery-feed-container" data-source="all" data-sort="for_you" data-next-cursor="test_cursor_123" data-has-more="1" data-session-id="sess_abc" data-user-id="1" data-preference-version="3" data-learn-from-behavior="0" data-tenant-id="default" data-locale="tr">
        <article class="feed-card" data-thread-id="10" data-category-id="2" data-author-id="5">
          <div class="feed-card__header">
            <span class="feed-card__reason-badge">Önerilen</span>
            <div class="feed-card__menu-dropdown">
              <button type="button" class="feed-card__menu-btn" data-menu-toggle aria-label="Seçenekler"></button>
              <div class="feed-card__menu-popover" hidden>
                <button type="button" class="feed-card__menu-item" data-action="not_interested" data-thread-id="10">İlgilenmiyorum</button>
                <button type="button" class="feed-card__menu-item" data-action="hide" data-thread-id="10">Gizle</button>
              </div>
            </div>
          </div>
          <div class="feed-card__body">
            <h2 class="feed-card__title">
              <a href="${routePath('threads.show', { id: 'test' })}" class="feed-card__title-link">Test Konusu</a>
            </h2>
            <p class="feed-card__excerpt">Güvenli içerik özeti burada yer alıyor.</p>
          </div>
        </article>
      </div>
      <div id="feed-scroll-sentinel"></div>
      <div id="feed-loading-indicator" hidden></div>
      <div id="feed-pagination-box" hidden>
        <button type="button" id="feed-load-more-btn">Daha Fazla Konu Yükle</button>
        <div id="feed-end-note" hidden>Akışın sonuna geldiniz</div>
      </div>

      <div class="discovery-page__actions">
        <button type="button" id="feed-open-preferences-btn"></button>
      </div>

      <template id="feed-empty-state-template">
        <div id="feed-empty-state">
          <div class="card status-card status-card--info badge--info status-card--motion" role="status">
            <div class="status-card__icon-wrap" aria-hidden="true">
              <i class="fa-solid fa-compass"></i>
            </div>
            <div class="status-card__content">
              <h4 class="status-card__title">Henüz keşfedilecek konu bulunamadı</h4>
              <div class="status-card__message">Topluluğa yeni konular eklendikçe veya ilgi alanlarınızı belirledikçe akışınız burada şekillenecektir.</div>
            </div>
            <div class="status-card__actions">
              <a href="/" class="btn btn--primary btn--sm"><i class="fa-solid fa-house mr-1.5" aria-hidden="true"></i>Ana Sayfaya Dön</a>
            </div>
          </div>
        </div>
      </template>

      <div id="feed-preferences-modal" hidden>
        <button data-modal-close></button>
        <form id="feed-preferences-form">
          <div class="feed-slider-container">
            <div class="feed-slider-track-wrap">
              <div class="feed-track-bg"></div>
              <div class="feed-track-fill" id="feed-ratio-fill" style="width: 50%;"></div>
              <input type="range" id="feed-pref-ratio" min="0.10" max="0.50" step="0.05" value="0.30" class="feed-pref-slider" />
            </div>
            <div class="feed-slider-ticks">
              <button type="button" class="feed-slider-tick" data-ratio-val="0.10"><span class="feed-slider-tick__dot"></span><span class="feed-slider-tick__label">%10</span></button>
              <button type="button" class="feed-slider-tick active" data-ratio-val="0.30"><span class="feed-slider-tick__dot"></span><span class="feed-slider-tick__label">%30</span></button>
              <button type="button" class="feed-slider-tick" data-ratio-val="0.50"><span class="feed-slider-tick__dot"></span><span class="feed-slider-tick__label">%50</span></button>
            </div>
          </div>
          <span id="feed-ratio-value">%30</span>
          <input type="checkbox" id="feed-pref-learn" checked />
          <button type="submit" id="feed-pref-save-btn">Kaydet</button>
        </form>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation(() =>
      Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ success: true, data: { items: [], has_more: false } })
      })
    );
  });

  afterEach(() => {
    window.discoveryFeedController?.destroy();
    vi.useRealTimers();
    vi.restoreAllMocks();
  });

  it('renders card with correct data attributes and excerpt', () => {
    const card = document.querySelector('.feed-card');
    expect(card).not.toBeNull();
    expect(card.getAttribute('data-thread-id')).toBe('10');
    expect(card.getAttribute('data-category-id')).toBe('2');

    const excerpt = card.querySelector('.feed-card__excerpt');
    expect(excerpt.textContent).toBe('Güvenli içerik özeti burada yer alıyor.');
  });

  it('toggles feedback dropdown menu on button click', () => {
    const controller = new DiscoveryFeedController();
    const menuBtn = document.querySelector('[data-menu-toggle]');
    const popover = document.querySelector('.feed-card__menu-popover');

    expect(popover.hasAttribute('hidden')).toBe(true);

    menuBtn.click();
    expect(popover.hasAttribute('hidden')).toBe(false);
    expect(menuBtn.getAttribute('aria-expanded')).toBe('true');

    document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(popover.hasAttribute('hidden')).toBe(true);
    expect(menuBtn.getAttribute('aria-expanded')).toBe('false');
    controller.destroy();
  });

  it('shows the manual load button when IntersectionObserver is unavailable', () => {
    const originalObserver = window.IntersectionObserver;
    window.IntersectionObserver = undefined;
    const paginationBox = document.getElementById('feed-pagination-box');
    expect(paginationBox.hasAttribute('hidden')).toBe(true);

    const controller = new DiscoveryFeedController();

    expect(paginationBox.hasAttribute('hidden')).toBe(false);
    controller.destroy();
    window.IntersectionObserver = originalObserver;
  });

  it('updates preferences modal slider percentage display, fill, and active ticks on input and tick click', () => {
    const controller = new DiscoveryFeedController();
    const ratioInput = document.getElementById('feed-pref-ratio');
    const ratioVal = document.getElementById('feed-ratio-value');
    const ratioFill = document.getElementById('feed-ratio-fill');
    const ticks = document.querySelectorAll('.feed-slider-tick');

    ratioInput.value = '0.40';
    ratioInput.dispatchEvent(new Event('input', { bubbles: true }));

    expect(ratioVal.textContent).toBe('%40');
    expect(ratioFill.style.width).toBe('75%');
    expect(ticks[1].classList.contains('active')).toBe(false);

    ticks[2].click();
    expect(ratioInput.value).toBe('0.50');
    expect(ratioVal.textContent).toBe('%50');
    expect(ratioFill.style.width).toBe('100%');
    expect(ticks[2].classList.contains('active')).toBe(true);

    ticks[0].click();
    expect(ratioInput.value).toBe('0.10');
    expect(ratioVal.textContent).toBe('%10');
    expect(ratioFill.style.width).toBe('0%');
    expect(ticks[0].classList.contains('active')).toBe(true);

    controller.destroy();
  });

  it('formats percentage according to locale (TR vs EN/DE)', () => {
    const controllerTr = new DiscoveryFeedController();
    expect(controllerTr.formatPercent(0.30)).toBe('%30');
    expect(controllerTr.formatPercent(0.10)).toBe('%10');
    controllerTr.destroy();

    document.getElementById('discovery-feed-container').setAttribute('data-locale', 'en');
    delete document.getElementById('discovery-feed-container').dataset.feedBound;
    const controllerEn = new DiscoveryFeedController();
    expect(controllerEn.formatPercent(0.30)).toBe('30%');
    expect(controllerEn.formatPercent(0.50)).toBe('50%');
    controllerEn.destroy();

    document.getElementById('discovery-feed-container').setAttribute('data-locale', 'de');
    delete document.getElementById('discovery-feed-container').dataset.feedBound;
    const controllerDe = new DiscoveryFeedController();
    expect(controllerDe.formatPercent(0.30)).toBe('30%');
    expect(controllerDe.formatPercent(0.45)).toBe('45%');
    controllerDe.destroy();
  });

  it('keeps the initial feed when stored state belongs to another preference revision', () => {
    const card = document.querySelector('.feed-card');
    sessionStorage.setItem('discovery_feed_state', JSON.stringify({
      html: '<article class="feed-card" data-thread-id="99"></article>',
      scrollY: 200,
      tenantId: 'default',
      userId: 1,
      locale: 'tr',
      preferenceVersion: 2,
      savedAt: Date.now(),
    }));

    const controller = new DiscoveryFeedController();

    expect(document.querySelector('.feed-card')).toBe(card);
    expect(sessionStorage.getItem('discovery_feed_state')).toBeNull();
    controller.destroy();
  });

  it('keeps the card when feedback persistence fails', async () => {
    window.__appConfig = { api: { feedFeedback: '/api/v1/feed/feedback' } };
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      status: 422,
      json: () => Promise.resolve({ message: 'Invalid feedback' }),
    });
    const controller = new DiscoveryFeedController();
    const card = document.querySelector('.feed-card');

    await controller.sendFeedback('hide', 'thread', 10, card);

    expect(document.querySelector('.feed-card')).toBe(card);
    controller.destroy();
  });

  it('sends the csrf token and removes a card after feedback succeeds', async () => {
    vi.useFakeTimers();
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-123">';
    window.__appConfig = { api: { feedFeedback: '/api/v1/feed/feedback' } };
    const controller = new DiscoveryFeedController();
    const card = document.querySelector('.feed-card');

    await controller.sendFeedback('hide', 'thread', 10, card);
    await vi.advanceTimersByTimeAsync(350);

    expect(fetch).toHaveBeenCalledWith('/api/v1/feed/feedback', expect.objectContaining({
      headers: expect.objectContaining({ 'X-CSRF-Token': 'csrf-123' }),
    }));
    expect(document.querySelector('.feed-card')).toBeNull();
    controller.destroy();
  });

  it('continues mounting when session storage access is blocked', () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new Error('Storage blocked');
    });

    expect(() => new DiscoveryFeedController()).not.toThrow();
  });

  it('switches content source when tab is clicked and fetches new feed', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    const controller = new DiscoveryFeedController();
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');

    await blogTab.click();

    expect(controller.source).toBe('blog');
    expect(blogTab.classList.contains('is-active')).toBe(true);
    expect(fetch).toHaveBeenCalledWith(expect.stringContaining('source=blog'), expect.any(Object));
    controller.destroy();
  });

  it('switches content sort when sort button is clicked and fetches new feed', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    const controller = new DiscoveryFeedController();
    const popularBtn = document.querySelector('.discovery-sort-btn[data-sort="popular"]');

    await popularBtn.click();

    expect(controller.sort).toBe('popular');
    expect(popularBtn.classList.contains('is-active')).toBe(true);
    expect(fetch).toHaveBeenCalledWith(expect.stringContaining('sort=popular'), expect.any(Object));
    controller.destroy();
  });

  it('appends server-rendered html directly when card.html is provided', () => {
    const controller = new DiscoveryFeedController();
    const items = [
      {
        content_key: 'blog:42',
        content_type: 'blog',
        content_id: 42,
        html: '<article class="feed-card feed-card--blog" data-content-key="blog:42"><h2 class="feed-card__title">Blog Başlığı</h2></article>',
      }
    ];

    controller.appendCards(items);

    const appended = document.querySelector('[data-content-key="blog:42"]');
    expect(appended).not.toBeNull();
    expect(appended.querySelector('.feed-card__title').textContent).toBe('Blog Başlığı');
    controller.destroy();
  });

  it('deduplicates cards by data-content-key and data-thread-id', () => {
    const controller = new DiscoveryFeedController();
    const items = [
      {
        thread_id: 10,
        content_key: 'thread:10',
        title: 'Duplicate Thread',
      },
      {
        thread_id: 99,
        content_key: 'thread:99',
        title: 'New Thread',
      }
    ];

    controller.appendCards(items);

    const initialCardCount = document.querySelectorAll('.feed-card[data-thread-id="10"]').length;
    expect(initialCardCount).toBe(1);
    expect(document.querySelector('.feed-card[data-thread-id="99"]')).not.toBeNull();
    controller.destroy();
  });

  it('disables load more button while loading next page and re-enables after', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    let resolver;
    global.fetch = vi.fn().mockImplementation(() => new Promise((resolve) => {
      resolver = resolve;
    }));

    const controller = new DiscoveryFeedController();
    const loadBtn = document.getElementById('feed-load-more-btn');

    const promise = controller.loadNextPage();
    expect(loadBtn.disabled).toBe(true);

    resolver({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [{ thread_id: 88, title: 'Item 88' }],
          next_cursor: 'cur_next',
          has_more: true,
        }
      })
    });
    await promise;

    expect(loadBtn.disabled).toBe(false);
    expect(controller.nextCursor).toBe('cur_next');
    controller.destroy();
  });

  it('handles 409 session expired cleanly without throwing', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      status: 409,
      json: () => Promise.resolve({ message: 'Session expired' }),
    });

    const controller = new DiscoveryFeedController();
    const resetSpy = vi.spyOn(controller, 'resetAndReload').mockResolvedValue();

    await controller.loadNextPage();

    expect(resetSpy).toHaveBeenCalled();
    controller.destroy();
  });

  it('preserves empty state card across empty tab switches by cloning template', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve({ data: { items: [], has_more: false } }),
    });

    const controller = new DiscoveryFeedController();
    const forumTab = document.querySelector('.discovery-tab[data-source="forum"]');
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');

    forumTab.click();
    await vi.waitFor(() => {
      expect(document.getElementById('feed-empty-state')).not.toBeNull();
      expect(document.querySelector('.status-card__title').textContent).toBe('Henüz keşfedilecek konu bulunamadı');
    });

    blogTab.click();
    await vi.waitFor(() => {
      expect(document.getElementById('feed-empty-state')).not.toBeNull();
      expect(document.querySelector('.status-card__title').textContent).toBe('Henüz keşfedilecek konu bulunamadı');
      expect(document.querySelector('.status-card__message').textContent).toContain('Topluluğa yeni konular');
    });
    controller.destroy();
  });

  it('transitions from empty to populated and back to empty cleanly', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    const controller = new DiscoveryFeedController();
    const forumTab = document.querySelector('.discovery-tab[data-source="forum"]');
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');

    global.fetch = vi.fn().mockResolvedValueOnce({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [
            { thread_id: 101, title: 'Item 101' },
            { thread_id: 102, title: 'Item 102' },
          ],
          has_more: true,
        },
      }),
    });

    forumTab.click();
    await vi.waitFor(() => {
      expect(document.getElementById('feed-empty-state')).toBeNull();
      expect(document.querySelectorAll('.feed-card').length).toBe(2);
    });

    global.fetch = vi.fn().mockResolvedValueOnce({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [],
          has_more: false,
        },
      }),
    });

    blogTab.click();
    await vi.waitFor(() => {
      expect(document.querySelectorAll('.feed-card').length).toBe(0);
      expect(document.getElementById('feed-empty-state')).not.toBeNull();
    });
    controller.destroy();
  });

  it('ignores earlier delayed responses on fast tab switching to prevent race conditions', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    let forumResolver;
    let blogResolver;

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('source=forum')) {
        return new Promise((resolve) => {
          forumResolver = resolve;
        });
      }
      if (url.includes('source=blog')) {
        return new Promise((resolve) => {
          blogResolver = resolve;
        });
      }
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ data: { items: [], has_more: false } }),
      });
    });

    const controller = new DiscoveryFeedController();
    const forumTab = document.querySelector('.discovery-tab[data-source="forum"]');
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');

    forumTab.click();
    blogTab.click();

    expect(controller.source).toBe('blog');

    blogResolver({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [{ content_type: 'blog', content_id: 77, title: 'Blog 77' }],
          has_more: false,
        },
      }),
    });

    await vi.waitFor(() => {
      expect(document.querySelectorAll('.feed-card').length).toBe(1);
      expect(document.querySelector('.feed-card').getAttribute('data-content-key')).toBe('blog:77');
    });

    forumResolver({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [{ thread_id: 55, title: 'Old Forum 55' }],
          has_more: false,
        },
      }),
    });

    await new Promise((resolve) => setTimeout(resolve, 50));

    expect(controller.source).toBe('blog');
    expect(document.querySelectorAll('.feed-card').length).toBe(1);
    expect(document.querySelector('.feed-card').getAttribute('data-content-key')).toBe('blog:77');
    expect(document.querySelector('[data-thread-id="55"]')).toBeNull();
    controller.destroy();
  });

  it('preserves preferences modal event listeners after tab switches', async () => {
    const originalLocation = window.location;
    delete window.location;
    window.location = {
      ...originalLocation,
      href: originalLocation.href,
      origin: originalLocation.origin,
      search: originalLocation.search,
      pathname: originalLocation.pathname,
      reload: vi.fn(),
    };
    window.__appConfig = {
      api: {
        feedDiscover: '/api/v1/feed/discover',
        userFeedPreferences: '/api/v1/user/feed-preferences',
      },
    };
    global.fetch = vi.fn().mockImplementation((url, opts) => {
      if (url.includes('/api/v1/feed/discover')) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({ data: { items: [], has_more: false } }),
        });
      }
      if (url.includes('/api/v1/user/feed-preferences') && (!opts || opts.method === 'GET' || !opts.method)) {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({ discovery_ratio: 0.35, learn_from_behavior: true }),
        });
      }
      if (url.includes('/api/v1/user/feed-preferences') && opts?.method === 'PUT') {
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve({ success: true }),
        });
      }
      return Promise.resolve({
        ok: true,
        json: () => Promise.resolve({}),
      });
    });

    const controller = new DiscoveryFeedController();
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');
    blogTab.click();

    const openBtn = document.getElementById('feed-open-preferences-btn');
    const modal = document.getElementById('feed-preferences-modal');
    expect(modal.hasAttribute('hidden')).toBe(true);

    openBtn.click();
    expect(modal.hasAttribute('hidden')).toBe(false);

    const form = document.getElementById('feed-preferences-form');
    const ratioInput = document.getElementById('feed-pref-ratio');
    ratioInput.value = '0.40';

    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

    await vi.waitFor(() => {
      expect(fetch).toHaveBeenCalledWith('/api/v1/user/feed-preferences', expect.objectContaining({
        method: 'PUT',
        body: JSON.stringify({
          discovery_ratio: 0.40,
          learn_from_behavior: true,
        }),
      }));
    });
    window.location = originalLocation;
    controller.destroy();
  });

  it('displays error state with retry button on server error instead of empty card', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    global.fetch = vi.fn().mockResolvedValueOnce({
      ok: false,
      status: 500,
      json: () => Promise.resolve({ message: 'Internal server error' }),
    });

    const controller = new DiscoveryFeedController();
    const blogTab = document.querySelector('.discovery-tab[data-source="blog"]');

    blogTab.click();

    await vi.waitFor(() => {
      expect(document.getElementById('feed-empty-state')).toBeNull();
      const errorState = document.getElementById('feed-error-state');
      expect(errorState).not.toBeNull();
      expect(errorState.querySelector('.status-card__title').textContent).toBe('Internal server error');
    });

    const errorState = document.getElementById('feed-error-state');
    const retryBtn = errorState.querySelector('[data-action="feed-retry"]');
    expect(retryBtn).not.toBeNull();

    global.fetch = vi.fn().mockResolvedValueOnce({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [{ thread_id: 33, title: 'Recovered item' }],
          has_more: false,
        },
      }),
    });

    retryBtn.click();
    await vi.waitFor(() => {
      expect(document.getElementById('feed-error-state')).toBeNull();
      expect(document.querySelectorAll('.feed-card').length).toBe(1);
    });
    controller.destroy();
  });

  it('debounces double click on manual load more button', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    let resolver;
    let fetchCalls = 0;

    global.fetch = vi.fn().mockImplementation(() => {
      fetchCalls++;
      return new Promise((resolve) => {
        resolver = resolve;
      });
    });

    const controller = new DiscoveryFeedController();
    const loadBtn = document.getElementById('feed-load-more-btn');

    controller.loadNextPage();
    controller.loadNextPage();

    expect(fetchCalls).toBe(1);
    expect(loadBtn.disabled).toBe(true);

    resolver({
      ok: true,
      json: () => Promise.resolve({
        data: {
          items: [{ thread_id: 61, title: 'Item 61' }],
          next_cursor: 'cur_61',
          has_more: true,
        },
      }),
    });

    await vi.waitFor(() => {
      expect(loadBtn.disabled).toBe(false);
    });
    controller.destroy();
  });

  it('handles popstate navigation by updating active tab and sort and reloading', async () => {
    window.__appConfig = { api: { feedDiscover: '/api/v1/feed/discover' } };
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve({ data: { items: [], has_more: false } }),
    });

    const controller = new DiscoveryFeedController();
    history.pushState({}, '', '?source=blog&sort=latest');
    window.dispatchEvent(new PopStateEvent('popstate'));

    expect(controller.source).toBe('blog');
    expect(controller.sort).toBe('latest');
    expect(document.querySelector('.discovery-tab[data-source="blog"]').classList.contains('is-active')).toBe(true);
    expect(document.querySelector('.discovery-sort-btn[data-sort="latest"]').classList.contains('is-active')).toBe(true);
    controller.destroy();
  });
});
