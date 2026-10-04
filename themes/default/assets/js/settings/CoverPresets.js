import { getCsrfToken, showToast } from './ToastModalHelper.js';
import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';
import { UserSettingsGridNav } from './UserSettingsGridNav.js';

export class CoverPresetsManager {
  constructor(scope = document) {
    this.scope = scope;
    this.chunkSize = 16;
    this.renderedCount = this.chunkSize;
    this.matchingBanners = [];
  }

  renderChunks() {
    this.matchingBanners.forEach((item, index) => {
      if (index < this.renderedCount) {
        item.classList.remove('preset-chunk-hidden');
      } else {
        item.classList.add('preset-chunk-hidden');
      }
    });
  }

  filterBanners() {
    const container = (this.scope.querySelector ? this.scope : document).querySelector('#profile-appearance-settings') || document;
    const activeBtn = container.querySelector('.banner-filter-btn.btn--primary');
    const category = activeBtn ? (activeBtn.dataset.category || 'all') : 'all';
    const searchInput = container.querySelector('#appearance-banner-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const bannerItems = container.querySelectorAll('.banner-preset-select-btn');
    this.matchingBanners = [];

    bannerItems.forEach((item) => {
      const matchCategory = category === 'all' || item.dataset.category === category;
      const title = (item.dataset.title || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.presetSlug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || title.includes(query) || slug.includes(query);

      if (matchCategory && matchQuery) {
        item.classList.remove('hidden');
        this.matchingBanners.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    this.renderedCount = this.chunkSize;
    this.renderChunks();

    const presetsContainer = container.querySelector('#banner-presets-container');
    if (presetsContainer) {
      presetsContainer.scrollTop = 0;
      UserSettingsDomUtils.setupPresetImageLoaders(presetsContainer);
      UserSettingsGridNav.setupGrid2dNavigation(presetsContainer, {
        getMatchingItems: () => this.matchingBanners,
        getRenderedCount: () => this.renderedCount,
        setRenderedCount: (count) => { this.renderedCount = count; },
        renderChunks: () => this.renderChunks(),
        chunkSize: this.chunkSize,
        itemSelector: '.banner-preset-select-btn',
      });
      if (presetsContainer.dataset.scrollBound !== '1') {
        presetsContainer.dataset.scrollBound = '1';
        presetsContainer.addEventListener('scroll', () => {
          if (presetsContainer.scrollTop + presetsContainer.clientHeight >= presetsContainer.scrollHeight - 80) {
            if (this.renderedCount < this.matchingBanners.length) {
              this.renderedCount = Math.min(this.renderedCount + this.chunkSize, this.matchingBanners.length);
              this.renderChunks();
            }
          }
        }, { passive: true });
      }
    }

    const emptyEl = container.querySelector('#appearance-banner-empty');
    if (emptyEl) {
      if (this.matchingBanners.length === 0) {
        emptyEl.classList.remove('hidden');
      } else {
        emptyEl.classList.add('hidden');
      }
    }
  }

  switchCoverTab(tab, btn) {
    if (!tab) return;
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : ((this.scope && this.scope.querySelector) ? this.scope : doc);
    const allTabs = container.querySelectorAll('.cover-preset-tab-btn');
    allTabs.forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });

    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary', 'is-active');
      btn.setAttribute('aria-selected', 'true');
    } else {
      const targetBtn = container.querySelector(`.cover-preset-tab-btn[data-tab="${tab}"]`);
      if (targetBtn) {
        targetBtn.classList.remove('btn--outline');
        targetBtn.classList.add('btn--primary', 'is-active');
        targetBtn.setAttribute('aria-selected', 'true');
      }
    }

    const animePane = container.querySelector('#cover-tab-pane-anime-manga') || doc.getElementById('cover-tab-pane-anime-manga');
    const gradientsPane = container.querySelector('#cover-tab-pane-gradients') || doc.getElementById('cover-tab-pane-gradients');

    if (tab === 'anime-manga') {
      if (animePane) animePane.classList.remove('hidden');
      if (gradientsPane) gradientsPane.classList.add('hidden');
    } else {
      if (animePane) animePane.classList.add('hidden');
      if (gradientsPane) gradientsPane.classList.remove('hidden');
    }
  }

  switchBannerCategory(category, btn) {
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : ((this.scope && this.scope.querySelector) ? this.scope : doc);
    const filterBtns = container.querySelectorAll('.banner-filter-btn');
    filterBtns.forEach((b) => {
      b.classList.remove('btn--primary');
      b.classList.add('btn--outline');
    });
    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary');
    } else {
      const target = container.querySelector(`.banner-filter-btn[data-category="${category}"]`);
      if (target) {
        target.classList.remove('btn--outline');
        target.classList.add('btn--primary');
      }
    }

    this.filterBanners();
  }

  setupCoverEvents(root) {
    let bannerSearchTimer = null;
    let bannerSearchRaf = null;
    const scheduleFilterBanners = () => {
      if (bannerSearchTimer) clearTimeout(bannerSearchTimer);
      bannerSearchTimer = setTimeout(() => {
        if (bannerSearchRaf) cancelAnimationFrame(bannerSearchRaf);
        bannerSearchRaf = requestAnimationFrame(() => this.filterBanners());
      }, 75);
    };

    const bannerSearchInput = (this.scope.querySelector ? this.scope : document).querySelector('#appearance-banner-search');
    const bannerSearchClear = (this.scope.querySelector ? this.scope : document).querySelector('#appearance-banner-search-clear');
    if (bannerSearchInput && bannerSearchInput.dataset.bound !== '1') {
      bannerSearchInput.dataset.bound = '1';
      bannerSearchInput.addEventListener('input', () => {
        if (bannerSearchClear) {
          bannerSearchClear.classList.toggle('hidden', !bannerSearchInput.value);
        }
        scheduleFilterBanners();
      });
    }
    if (bannerSearchClear && bannerSearchClear.dataset.bound !== '1') {
      bannerSearchClear.dataset.bound = '1';
      bannerSearchClear.addEventListener('click', () => {
        if (bannerSearchInput) {
          bannerSearchInput.value = '';
          bannerSearchClear.classList.add('hidden');
          this.filterBanners();
          bannerSearchInput.focus();
        }
      });
    }

    root.querySelectorAll('.cover-preset-tab-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const tab = btn.dataset.tab || 'anime-manga';
        this.switchCoverTab(tab, btn);
      });
    });

    root.querySelectorAll('.banner-filter-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const category = btn.dataset.category || 'all';
        this.switchBannerCategory(category, btn);
      });
    });

    root.querySelectorAll('.banner-preset-select-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        const endpoint = btn.dataset.endpoint;
        if (!slug || !endpoint) return;

        const parentContainer = btn.closest('#profile-appearance-settings') || document;
        parentContainer.querySelectorAll('.banner-preset-select-btn').forEach((b) => {
          b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
        });
        parentContainer.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
          b.classList.remove('border-primary', 'shadow-lg', 'scale-105', 'is-active');
          b.classList.add('border-transparent');
          const badge = b.querySelector('span');
          if (badge) badge.remove();
        });

        btn.classList.add('border-primary', 'ring-2', 'ring-primary/40', 'is-active');

        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': getCsrfToken(),
            },
            body: JSON.stringify({ preset: slug, csrf_token: getCsrfToken() }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            showToast(data.message, 'success', this.scope);
            const previewBox = document.getElementById('cover-preview-box');
            const imgWrap = document.getElementById('appearance-cover-img-wrap');
            const img = document.getElementById('appearance-cover-img');
            if (previewBox) {
              previewBox.dataset.coverType = 'image';
            }
            if (imgWrap && img && data.cover_url) {
              img.src = data.cover_url;
              imgWrap.classList.remove('hidden');
            }
          } else {
            showToast(data.error || data.message, 'error', this.scope);
          }
        } catch (err) {
          showToast(err.message, 'error', this.scope);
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
          const imgWrap = document.getElementById('appearance-cover-img-wrap');
          if (imgWrap) imgWrap.classList.add('hidden');
        }

        root.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
          b.classList.remove('border-primary', 'shadow-lg', 'scale-105');
          b.classList.add('border-transparent');
          const badge = b.querySelector('span');
          if (badge) badge.remove();
        });

        btn.classList.remove('border-transparent');
        btn.classList.add('border-primary', 'shadow-lg', 'scale-105');
        const dot = document.createElement('span');
        dot.className = 'absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-primary ring-2 ring-white';
        btn.appendChild(dot);

        const endpoint = btn.dataset.endpoint || '';
        if (!endpoint) return;

        try {
          const res = await fetch(endpoint, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': getCsrfToken(),
            },
            body: JSON.stringify({
              cover_type: 'gradient',
              cover_gradient: presetKey,
            }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            showToast(data.message, 'success', this.scope);
          } else {
            showToast(data.error || data.message, 'error', this.scope);
          }
        } catch (err) {
          showToast(err.message, 'error', this.scope);
        }
      });
    });
  }
}
