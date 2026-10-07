import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';
import { UserSettingsGridNav } from './UserSettingsGridNav.js';

export class UserSettingsBannerPicker {
  static matchingBanners = [];
  static bannerRendered = 16;

  static filterBanners(root) {
    const container = root.querySelector('#profile-appearance-settings') || document;
    const activeBtn = container.querySelector('.banner-filter-btn.btn--primary');
    const category = activeBtn ? (activeBtn.dataset.category || 'all') : 'all';
    const searchInput = container.querySelector('#appearance-banner-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    UserSettingsBannerPicker.matchingBanners = [];

    container.querySelectorAll('.banner-preset-select-btn').forEach((item) => {
      const matchCategory = category === 'all' || item.dataset.category === category;
      const title = (item.dataset.title || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.presetSlug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || title.includes(query) || slug.includes(query);
      if (matchCategory && matchQuery) {
        item.classList.remove('hidden');
        UserSettingsBannerPicker.matchingBanners.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    UserSettingsBannerPicker.bannerRendered = 16;
    UserSettingsBannerPicker.matchingBanners.forEach((it, idx) => {
      it.classList.toggle('preset-chunk-hidden', idx >= UserSettingsBannerPicker.bannerRendered);
    });

    const presetsContainer = container.querySelector('#banner-presets-container');
    if (presetsContainer) {
      UserSettingsDomUtils.setupPresetImageLoaders(presetsContainer);
      UserSettingsGridNav.setupGrid2dNavigation(presetsContainer, {
        getMatchingItems: () => UserSettingsBannerPicker.matchingBanners,
        getRenderedCount: () => UserSettingsBannerPicker.bannerRendered,
        setRenderedCount: (c) => { UserSettingsBannerPicker.bannerRendered = c; },
        renderChunks: () => UserSettingsBannerPicker.matchingBanners.forEach((it, idx) => {
          it.classList.toggle('preset-chunk-hidden', idx >= UserSettingsBannerPicker.bannerRendered);
        }),
        chunkSize: 16,
        itemSelector: '.banner-preset-select-btn',
      });
    }

    const emptyEl = container.querySelector('#appearance-banner-empty');
    if (emptyEl) {
      emptyEl.classList.toggle('hidden', UserSettingsBannerPicker.matchingBanners.length > 0);
    }
  }

  static switchCoverTab(tab, btn, scope) {
    if (!tab) return;
    const doc = btn?.ownerDocument || document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : (scope.querySelector ? scope : doc);
    container.querySelectorAll('.cover-preset-tab-btn').forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });
    const target = btn || container.querySelector(`.cover-preset-tab-btn[data-tab="${tab}"]`);
    if (target) {
      target.classList.remove('btn--outline');
      target.classList.add('btn--primary', 'is-active');
      target.setAttribute('aria-selected', 'true');
    }
    const animePane = container.querySelector('#cover-tab-pane-anime-manga') || doc.getElementById('cover-tab-pane-anime-manga');
    const gradientsPane = container.querySelector('#cover-tab-pane-gradients') || doc.getElementById('cover-tab-pane-gradients');
    if (animePane) animePane.classList.toggle('hidden', tab !== 'anime-manga');
    if (gradientsPane) gradientsPane.classList.toggle('hidden', tab === 'anime-manga');
  }

  static switchBannerCategory(category, btn, root) {
    const doc = btn?.ownerDocument || document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : (root.querySelector ? root : doc);
    container.querySelectorAll('.banner-filter-btn').forEach((b) => {
      b.classList.remove('btn--primary');
      b.classList.add('btn--outline');
    });
    const target = btn || container.querySelector(`.banner-filter-btn[data-category="${category}"]`);
    if (target) {
      target.classList.remove('btn--outline');
      target.classList.add('btn--primary');
    }
    UserSettingsBannerPicker.filterBanners(root);
  }

  static init(root, scope) {
    root.querySelectorAll('.cover-preset-tab-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        UserSettingsBannerPicker.switchCoverTab(btn.dataset.tab || 'anime-manga', btn, scope);
      });
    });

    root.querySelectorAll('.banner-filter-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        UserSettingsBannerPicker.switchBannerCategory(btn.dataset.category || 'all', btn, root);
      });
    });

    root.querySelectorAll('.banner-preset-select-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        const endpoint = btn.dataset.endpoint || window.__appConfig?.api?.socialCoverPreset || '';
        if (!slug || !endpoint) return;
        const parent = btn.closest('#profile-appearance-settings') || document;
        parent.querySelectorAll('.banner-preset-select-btn').forEach((b) => b.classList.remove('border-primary', 'is-active'));
        btn.classList.add('border-primary', 'is-active');

        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() },
            body: JSON.stringify({ preset: slug, csrf_token: UserSettingsDomUtils.getCsrfToken() }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            UserSettingsDomUtils.showToast(data.message, 'success', scope);
            const previewBox = document.getElementById('cover-preview-box');
            const imgWrap = document.getElementById('appearance-cover-img-wrap');
            const img = document.getElementById('appearance-cover-img');
            if (previewBox) previewBox.dataset.coverType = 'image';
            if (imgWrap && img && data.cover_url) {
              img.src = data.cover_url;
              imgWrap.classList.remove('hidden');
            }
          } else {
            UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
          }
        } catch (err) {
          UserSettingsDomUtils.showToast(err.message, 'error', scope);
        }
      });
    });

    root.querySelectorAll('.cover-gradient-preset-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const presetKey = btn.dataset.presetKey;
        const previewBox = document.getElementById('cover-preview-box');
        if (previewBox && presetKey) {
          previewBox.dataset.gradient = presetKey;
          previewBox.dataset.coverType = 'gradient';
          document.getElementById('appearance-cover-img-wrap')?.classList.add('hidden');
        }
        root.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
          b.classList.remove('border-primary');
          b.classList.add('border-transparent');
        });
        btn.classList.remove('border-transparent');
        btn.classList.add('border-primary');
        const endpoint = btn.dataset.endpoint || window.__appConfig?.api?.socialCover || '';
        if (!endpoint) return;
        try {
          const res = await fetch(endpoint, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken() },
            body: JSON.stringify({ cover_type: 'gradient', cover_gradient: presetKey }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) UserSettingsDomUtils.showToast(data.message, 'success', scope);
          else UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
        } catch (err) {
          UserSettingsDomUtils.showToast(err.message, 'error', scope);
        }
      });
    });

    const bannerContainer = root.querySelector('#banner-presets-container');
    if (bannerContainer) {
      UserSettingsBannerPicker.filterBanners(root);
      UserSettingsDomUtils.setupPresetImageLoaders(bannerContainer);
    }
  }
}
