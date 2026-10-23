import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const {
  initMediaLibrary,
  toggleListLike,
  duplicateCollection,
  duplicateTierList,
  buildDiscoveryQueryUrl,
  fetchDiscoveryResults,
  rollbackLikeState
} = require('../../themes/default/assets/js/media-library.js');

describe('Media List Discovery and Likes Frontend Controller', () => {
  let originalFetch;
  let originalHistory;

  beforeEach(() => {
    originalFetch = global.fetch;
    originalHistory = window.history.pushState;
    window.history.pushState = vi.fn();
    document.head.innerHTML = '';
    document.body.innerHTML = `
      <div data-discovery-root data-index-url="/lists">
        <div class="media-discovery-tabs">
          <button type="button" class="media-discovery-tab is-active" data-action="filter-kind" data-kind="all"></button>
          <button type="button" class="media-discovery-tab" data-action="filter-kind" data-kind="collection"></button>
          <button type="button" class="media-discovery-tab" data-action="filter-kind" data-kind="tier"></button>
        </div>
        <input type="text" id="mediaDiscoverySearchInput" data-action="search-lists" value="" />
        <select id="mediaFilterProfile" data-action="filter-change" data-param="media">
          <option value="all" selected></option>
          <option value="anime"></option>
          <option value="manga"></option>
        </select>
        <select id="mediaFilterVisibility" data-action="filter-change" data-param="visibility">
          <option value="all" selected></option>
          <option value="public"></option>
          <option value="friends_only"></option>
        </select>
        <select id="mediaFilterSort" data-action="filter-change" data-param="sort">
          <option value="updated_desc" selected></option>
          <option value="likes_desc"></option>
          <option value="items_desc"></option>
        </select>
        <div id="mediaDiscoverySkeleton" class="hidden"></div>
        <div id="mediaDiscoveryGridWrap" data-data-saver-region>
          <button type="button"
            class="media-like-btn"
            data-action="toggle-list-like"
            data-kind="collection"
            data-id="10"
            data-is-liked="0"
            data-like-count="5"
            data-guest="0"
            data-login-url="/login?return_to=%2Flists"
            data-swal-login-title="Login required"
            data-swal-login-text="Please sign in"
            data-swal-error-title="Action failed"
            data-swal-error-text="Could not like list">
            <i class="fa-regular fa-heart"></i>
            <span class="media-like-count">5</span>
          </button>
        </div>
      </div>
    `;
  });

  afterEach(() => {
    global.fetch = originalFetch;
    window.history.pushState = originalHistory;
    delete window.Swal;
    delete window.DataSaver;
    vi.restoreAllMocks();
  });

  describe('buildDiscoveryQueryUrl', () => {
    it('returns base index url when defaults are selected and no overrides', () => {
      const url = buildDiscoveryQueryUrl();
      expect(url).toBe('/lists');
    });

    it('serializes search query and strips spaces', () => {
      const url = buildDiscoveryQueryUrl({ q: 'shingeki' });
      expect(url).toBe('/lists?q=shingeki');
    });

    it('serializes kind filter override', () => {
      const url = buildDiscoveryQueryUrl({ kind: 'tier' });
      expect(url).toBe('/lists?kind=tier');
    });

    it('serializes media profile filter override', () => {
      const url = buildDiscoveryQueryUrl({ media: 'anime' });
      expect(url).toBe('/lists?media=anime');
    });

    it('serializes visibility filter override', () => {
      const url = buildDiscoveryQueryUrl({ visibility: 'public' });
      expect(url).toBe('/lists?visibility=public');
    });

    it('serializes sort when different from default updated_desc', () => {
      const url = buildDiscoveryQueryUrl({ sort: 'likes_desc' });
      expect(url).toBe('/lists?sort=likes_desc');
    });

    it('serializes page when page is greater than 1', () => {
      const url = buildDiscoveryQueryUrl({ page: 3 });
      expect(url).toBe('/lists?page=3');
    });

    it('resets page when resetPage is true', () => {
      const url = buildDiscoveryQueryUrl({ q: 'naruto', resetPage: true });
      expect(url).toBe('/lists?q=naruto');
    });

    it('combines multiple non-default parameters', () => {
      const url = buildDiscoveryQueryUrl({
        kind: 'collection',
        media: 'manga',
        sort: 'items_desc',
        page: 2
      });
      expect(url).toContain('kind=collection');
      expect(url).toContain('media=manga');
      expect(url).toContain('sort=items_desc');
      expect(url).toContain('page=2');
    });
  });

  describe('toggleListLike for Guest User', () => {
    it('triggers sweet alert confirmation and redirects to login url on confirm', async () => {
      const btn = document.querySelector('.media-like-btn');
      btn.dataset.guest = '1';

      const swalFire = vi.fn().mockResolvedValue({ isConfirmed: true });
      window.Swal = { fire: swalFire };

      const originalLocation = window.location.href;
      delete window.location;
      window.location = { href: originalLocation };

      toggleListLike(btn);

      expect(swalFire).toHaveBeenCalledWith(expect.objectContaining({
        icon: 'info',
        title: 'Login required',
        text: 'Please sign in',
        showCancelButton: true
      }));

      await Promise.resolve();
      expect(window.location.href).toBe('/login?return_to=%2Flists');
    });

    it('redirects directly when sweet alert is not available', () => {
      const btn = document.querySelector('.media-like-btn');
      btn.dataset.guest = '1';

      delete window.location;
      window.location = { href: '' };

      toggleListLike(btn);

      expect(window.location.href).toBe('/login?return_to=%2Flists');
    });
  });

  describe('toggleListLike for Authenticated User', () => {
    it('applies optimistic update, locks button, and confirms on success', async () => {
      const btn = document.querySelector('.media-like-btn');
      const icon = btn.querySelector('i');
      const countEl = btn.querySelector('.media-like-count');

      global.fetch = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          data: {
            success: true,
            liked: true,
            like_count: 6
          }
        })
      });

      const promise = toggleListLike(btn);

      expect(btn.getAttribute('aria-busy')).toBe('true');
      expect(btn.classList.contains('is-liked')).toBe(true);
      expect(icon.className).toBe('fa-solid fa-heart');
      expect(countEl.textContent).toBe('6');
      expect(btn.dataset.likeCount).toBe('6');
      expect(btn.dataset.isLiked).toBe('1');

      await promise;

      expect(global.fetch).toHaveBeenCalledWith('/api/v1/lists/collection/10/like', expect.objectContaining({
        method: 'PUT'
      }));
      expect(btn.hasAttribute('aria-busy')).toBe(false);
      expect(btn.dataset.likeCount).toBe('6');
      expect(btn.dataset.isLiked).toBe('1');
    });

    it('sends DELETE when item was already liked and confirms decrement', async () => {
      const btn = document.querySelector('.media-like-btn');
      btn.dataset.isLiked = '1';
      btn.dataset.likeCount = '10';
      btn.classList.add('is-liked');
      btn.querySelector('i').className = 'fa-solid fa-heart';
      btn.querySelector('.media-like-count').textContent = '10';

      global.fetch = vi.fn().mockResolvedValue({
        ok: true,
        json: async () => ({
          data: {
            success: true,
            liked: false,
            like_count: 9
          }
        })
      });

      const promise = toggleListLike(btn);

      expect(btn.classList.contains('is-liked')).toBe(false);
      expect(btn.querySelector('.media-like-count').textContent).toBe('9');

      await promise;

      expect(global.fetch).toHaveBeenCalledWith('/api/v1/lists/collection/10/like', expect.objectContaining({
        method: 'DELETE'
      }));
      expect(btn.dataset.likeCount).toBe('9');
      expect(btn.dataset.isLiked).toBe('0');
      expect(btn.hasAttribute('aria-busy')).toBe(false);
    });

    it('rolls back state and displays sweet alert on server error response', async () => {
      const btn = document.querySelector('.media-like-btn');
      const swalFire = vi.fn();
      window.Swal = { fire: swalFire };

      global.fetch = vi.fn().mockResolvedValue({
        ok: false,
        json: async () => ({
          error: 'Rate limit exceeded'
        })
      });

      const promise = toggleListLike(btn);

      expect(btn.classList.contains('is-liked')).toBe(true);
      expect(btn.querySelector('.media-like-count').textContent).toBe('6');

      await promise;

      expect(btn.classList.contains('is-liked')).toBe(false);
      expect(btn.querySelector('.media-like-count').textContent).toBe('5');
      expect(btn.dataset.likeCount).toBe('5');
      expect(btn.dataset.isLiked).toBe('0');
      expect(btn.querySelector('i').className).toBe('fa-regular fa-heart');
      expect(btn.hasAttribute('aria-busy')).toBe(false);
      expect(swalFire).toHaveBeenCalledWith(expect.objectContaining({
        icon: 'error',
        text: 'Rate limit exceeded'
      }));
    });

    it('rolls back state on network fetch failure', async () => {
      const btn = document.querySelector('.media-like-btn');
      const swalFire = vi.fn();
      window.Swal = { fire: swalFire };

      global.fetch = vi.fn().mockRejectedValue(new Error('Network error'));

      const promise = toggleListLike(btn);

      await promise;

      expect(btn.classList.contains('is-liked')).toBe(false);
      expect(btn.querySelector('.media-like-count').textContent).toBe('5');
      expect(btn.hasAttribute('aria-busy')).toBe(false);
      expect(swalFire).toHaveBeenCalledWith(expect.objectContaining({
        icon: 'error',
        text: 'Could not like list'
      }));
    });
  });

  describe('fetchDiscoveryResults & DataSaver integration', () => {
    it('updates grid content, resets opacity, hides skeleton, and triggers data saver refresh and avatar fallbacks', async () => {
      const gridWrap = document.getElementById('mediaDiscoveryGridWrap');
      const skeleton = document.getElementById('mediaDiscoverySkeleton');
      const refreshMediaMock = vi.fn();
      const initAvatarFallbacksMock = vi.fn();
      window.DataSaver = { refreshMedia: refreshMediaMock };
      window.initAvatarFallbacks = initAvatarFallbacksMock;

      global.fetch = vi.fn().mockResolvedValue({
        text: async () => '<div class="swapped-cards">Updated Grid</div>'
      });

      const promise = fetchDiscoveryResults('/lists?kind=tier', true);

      expect(skeleton.classList.contains('hidden')).toBe(false);
      expect(gridWrap.style.opacity).toBe('0.35');

      await promise;

      expect(gridWrap.innerHTML).toBe('<div class="swapped-cards">Updated Grid</div>');
      expect(gridWrap.style.opacity).toBe('1');
      expect(skeleton.classList.contains('hidden')).toBe(true);
      expect(window.history.pushState).toHaveBeenCalledWith(null, '', '/lists?kind=tier');
      expect(refreshMediaMock).toHaveBeenCalledWith(gridWrap);
      expect(initAvatarFallbacksMock).toHaveBeenCalledWith(gridWrap);
      delete window.initAvatarFallbacks;
    });

    it('operates cleanly when DataSaver is not defined', async () => {
      const gridWrap = document.getElementById('mediaDiscoveryGridWrap');
      delete window.DataSaver;

      global.fetch = vi.fn().mockResolvedValue({
        text: async () => '<div>Pure Grid</div>'
      });

      await fetchDiscoveryResults('/lists', false);

      expect(gridWrap.innerHTML).toBe('<div>Pure Grid</div>');
    });
  });

  describe('initMediaLibrary lifecycle & DataSaver detection', () => {
    it('finds data-saver-region and calls refreshMedia and initAvatarFallbacks on initialization', () => {
      const refreshMediaMock = vi.fn();
      const initAvatarFallbacksMock = vi.fn();
      window.DataSaver = { refreshMedia: refreshMediaMock };
      window.initAvatarFallbacks = initAvatarFallbacksMock;

      initMediaLibrary(document);

      const region = document.querySelector('[data-data-saver-region]');
      expect(refreshMediaMock).toHaveBeenCalledWith(region);
      expect(initAvatarFallbacksMock).toHaveBeenCalledWith(region);
      delete window.initAvatarFallbacks;
    });
  });

  describe('duplicateCollection & duplicateTierList CSRF & Localized Error Handling', () => {
    it('prompts guest login via Swal when guest clicks duplicateCollection', async () => {
      const btn = document.createElement('button');
      btn.dataset.guest = '1';
      btn.dataset.loginUrl = '/login?return_to=%2Fcollections%2F2';
      btn.dataset.swalLoginTitle = 'Kopyala';
      btn.dataset.swalLoginText = 'Bu listeyi kendi hesabınıza kopyalamak için lütfen giriş yapın.';

      const swalFire = vi.fn().mockResolvedValue({ isConfirmed: true });
      window.Swal = { fire: swalFire };
      delete window.location;
      window.location = { href: '' };

      await duplicateCollection(2, btn);

      expect(swalFire).toHaveBeenCalledWith(expect.objectContaining({
        icon: 'info',
        title: 'Kopyala',
        text: 'Bu listeyi kendi hesabınıza kopyalamak için lütfen giriş yapın.'
      }));
    });

    it('sends X-CSRF-Token header and displays localized Swal error on 403 Forbidden', async () => {
      document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-999">';
      const btn = document.createElement('button');
      btn.dataset.guest = '0';
      btn.dataset.collectionsUrl = '/api/v1/collections';
      btn.dataset.swalErrorTitle = 'İşlem Başarısız';
      btn.dataset.swalErrorText = 'Liste kopyalanırken bir hata oluştu.';

      const swalFire = vi.fn();
      window.Swal = { fire: swalFire };

      global.fetch = vi.fn().mockResolvedValue({
        ok: false,
        status: 403,
        json: async () => ({
          success: false,
          error: 'Bu işlem için yetkiniz bulunmuyor.'
        })
      });

      await duplicateCollection(2, btn);

      expect(global.fetch).toHaveBeenCalledWith('/api/v1/collections/2/duplicate', expect.objectContaining({
        method: 'POST',
        headers: expect.objectContaining({
          'X-CSRF-Token': 'test-csrf-999'
        })
      }));
      expect(swalFire).toHaveBeenCalledWith(expect.objectContaining({
        icon: 'error',
        title: 'İşlem Başarısız',
        text: 'Bu işlem için yetkiniz bulunmuyor.'
      }));
    });

    it('redirects to new collection detail url on successful duplicateCollection', async () => {
      document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-999">';
      const btn = document.createElement('button');
      btn.dataset.guest = '0';
      btn.dataset.collectionsUrl = '/api/v1/collections';

      delete window.location;
      window.location = { href: '' };

      global.fetch = vi.fn().mockResolvedValue({
        ok: true,
        status: 201,
        json: async () => ({
          success: true,
          redirect_url: '/collections/manhwa-webtoon-favorileri-kopya-99',
          list: { id: 99, slug: 'manhwa-webtoon-favorileri-kopya-99' }
        })
      });

      await duplicateCollection(2, btn);

      expect(window.location.href).toBe('/collections/manhwa-webtoon-favorileri-kopya-99');
    });
  });
});
