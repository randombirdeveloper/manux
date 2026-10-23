import { UserSettingsDomUtils } from '../settings/UserSettingsDomUtils.js';

export class CoverPicker {
  constructor(showToast) {
    this.showToast = showToast;
  }

  filterProfileBanners(container) {
    const parent = container || document;
    const searchInput = parent.querySelector('#profile-banner-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const activeCategoryBtn = parent.querySelector('.profile-banner-filter-btn.btn--primary');
    const category = activeCategoryBtn ? (activeCategoryBtn.dataset.category || 'all') : 'all';
    const clearBtn = parent.querySelector('#profile-banner-search-clear');
    if (clearBtn) {
      clearBtn.classList.toggle('hidden', query.length === 0);
    }
    const bannerItems = parent.querySelectorAll('.profile-banner-preset-btn');
    const matchingBannerItems = [];
    bannerItems.forEach((item) => {
      const matchCat = (category === 'all' || item.dataset.category === category);
      const title = (item.dataset.title || item.getAttribute('title') || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.presetSlug || '').toLocaleLowerCase('tr');
      const matchSearch = query === '' || title.includes(query) || slug.includes(query);
      if (matchCat && matchSearch) {
        item.classList.remove('hidden');
        matchingBannerItems.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    matchingBannerItems.forEach((item, index) => {
      item.classList.toggle('preset-chunk-hidden', index >= 16);
    });

    const bannerContainer = parent.querySelector('#profile-banner-presets-container');
    if (bannerContainer) {
      bannerContainer.scrollTop = 0;
      UserSettingsDomUtils.setupPresetImageLoaders(bannerContainer);
    }

    const emptyState = parent.querySelector('#profile-banner-empty');
    if (emptyState) {
      emptyState.classList.toggle('hidden', matchingBannerItems.length > 0);
    }
  }

  switchProfileCoverTab(tab, btn, root) {
    const doc = btn?.ownerDocument || document;
    const container = btn ? (btn.closest('#profile-cover-picker-panel') || doc) : doc;
    const tabs = container.querySelectorAll('.profile-cover-tab-btn');
    tabs.forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });
    const target = btn || container.querySelector(`.profile-cover-tab-btn[data-cover-tab="${tab}"]`);
    if (target) {
      target.classList.remove('btn--outline');
      target.classList.add('btn--primary', 'is-active');
      target.setAttribute('aria-selected', 'true');
    }
    const animePane = container.querySelector('#profile-cover-tab-anime-manga') || doc.getElementById('profile-cover-tab-anime-manga');
    const gradientsPane = container.querySelector('#profile-cover-tab-gradients') || doc.getElementById('profile-cover-tab-gradients');
    if (animePane) animePane.classList.toggle('hidden', tab !== 'anime-manga');
    if (gradientsPane) gradientsPane.classList.toggle('hidden', tab === 'anime-manga');
  }

  switchProfileBannerFilter(category, btn, root) {
    const doc = btn?.ownerDocument || document;
    const container = btn ? (btn.closest('#profile-cover-picker-panel') || doc) : doc;
    container.querySelectorAll('.profile-banner-filter-btn').forEach((b) => {
      b.classList.remove('btn--primary');
      b.classList.add('btn--outline');
    });
    const target = btn || container.querySelector(`.profile-banner-filter-btn[data-category="${category}"]`);
    if (target) {
      target.classList.remove('btn--outline');
      target.classList.add('btn--primary');
    }
    this.filterProfileBanners(container);
  }

  setup(root) {
    const btnToggleCover = root.querySelector ? root.querySelector('#btn-toggle-cover-picker') : document.getElementById('btn-toggle-cover-picker');
    const btnCloseCover = root.querySelector ? root.querySelector('#btn-close-cover-picker') : document.getElementById('btn-close-cover-picker');
    const coverPanel = root.querySelector ? root.querySelector('#profile-cover-picker-panel') : document.getElementById('profile-cover-picker-panel');
    const btnRemoveCustomCover = root.querySelector ? root.querySelector('#btn-remove-custom-cover') : document.getElementById('btn-remove-custom-cover');

    if (btnToggleCover && coverPanel && btnToggleCover.dataset.bound !== '1') {
      btnToggleCover.dataset.bound = '1';
      btnToggleCover.addEventListener('click', () => {
        const isHidden = coverPanel.classList.toggle('hidden');
        if (!isHidden) {
          coverPanel.querySelectorAll('img[data-src]:not([src])').forEach((img) => {
            img.src = img.dataset.src;
          });
        }
        btnToggleCover.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
      });
    }

    if (btnCloseCover && coverPanel && btnCloseCover.dataset.bound !== '1') {
      btnCloseCover.dataset.bound = '1';
      btnCloseCover.addEventListener('click', () => {
        coverPanel.classList.add('hidden');
        if (btnToggleCover) btnToggleCover.setAttribute('aria-expanded', 'false');
      });
    }

    root.querySelectorAll('.profile-cover-tab-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        this.switchProfileCoverTab(btn.dataset.coverTab || 'anime-manga', btn, root);
      });
    });

    root.querySelectorAll('.profile-banner-filter-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        this.switchProfileBannerFilter(btn.dataset.category || 'all', btn, root);
      });
    });

    const bannerPresetBtns = root.querySelectorAll('.profile-banner-preset-btn');
    bannerPresetBtns.forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        if (!slug) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
          const endpoint = window.__appConfig?.api?.socialCoverPreset || btn.dataset.presetUrl || '';
          if (!endpoint) return;
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ preset: slug, csrf_token: csrfToken }),
          });

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
            const currentImg = root.querySelector ? root.querySelector('#profile-cover-img') : document.getElementById('profile-cover-img');
            if (currentBanner) currentBanner.dataset.coverType = 'image';
            if (currentImg && data.cover_url) currentImg.src = data.cover_url;

            bannerPresetBtns.forEach((b) => {
              b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
              b.querySelector('.profile-banner-check-badge')?.remove();
            });

            root.querySelectorAll('.gradient-picker-item').forEach((el) => el.classList.remove('is-active'));
            btn.classList.add('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
            const badge = document.createElement('span');
            badge.className = 'profile-banner-check-badge';
            badge.innerHTML = '<i class="fa-solid fa-check"></i>';
            btn.appendChild(badge);

            if (btnRemoveCustomCover) btnRemoveCustomCover.classList.remove('hidden');
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          this.showToast('', 'error');
        }
      });
    });

    root.querySelectorAll('.gradient-picker-item').forEach((item) => {
      if (item.dataset.bound === '1') return;
      item.dataset.bound = '1';

      item.addEventListener('click', async () => {
        const gradientKey = item.dataset.gradientKey;
        if (!gradientKey) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
          const coverEndpoint = item.closest('[data-cover-endpoint]')?.dataset?.coverEndpoint || window.__appConfig?.api?.socialCover || '';
          if (!coverEndpoint) return;
          const res = await fetch(coverEndpoint, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ cover_type: 'gradient', cover_gradient: gradientKey }),
          });

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
            if (currentBanner) {
              currentBanner.dataset.gradient = data.cover_gradient || gradientKey;
              currentBanner.dataset.coverType = 'gradient';
            }
            root.querySelectorAll('.gradient-picker-item').forEach((el) => el.classList.remove('is-active'));
            item.classList.add('is-active');
            if (btnRemoveCustomCover) btnRemoveCustomCover.classList.add('hidden');
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          this.showToast('', 'error');
        }
      });
    });

    if (btnRemoveCustomCover && btnRemoveCustomCover.dataset.bound !== '1') {
      btnRemoveCustomCover.dataset.bound = '1';
      btnRemoveCustomCover.addEventListener('click', async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
          btnRemoveCustomCover.disabled = true;
          const coverEndpoint = btnRemoveCustomCover.dataset.endpoint || window.__appConfig?.api?.socialCover || '';
          if (!coverEndpoint) return;
          const res = await fetch(coverEndpoint, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ cover_type: 'gradient', cover_gradient: 'sunset_blaze' }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
            if (currentBanner) {
              currentBanner.dataset.gradient = 'sunset_blaze';
              currentBanner.dataset.coverType = 'gradient';
            }
            btnRemoveCustomCover.classList.add('hidden');
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          this.showToast('', 'error');
        } finally {
          btnRemoveCustomCover.disabled = false;
        }
      });
    }

    const coverInput = root.querySelector ? root.querySelector('#profile-cover-input') : document.getElementById('profile-cover-input');
    if (coverInput && coverInput.dataset.bound !== '1') {
      coverInput.dataset.bound = '1';
      coverInput.addEventListener('change', async () => {
        const file = coverInput.files?.[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('cover', file);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
          const coverUploadEndpoint = window.__appConfig?.api?.socialCoverUpload || coverInput.dataset.uploadUrl || '';
          if (!coverUploadEndpoint) return;
          const res = await fetch(coverUploadEndpoint, { method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: formData });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
            const currentImg = root.querySelector ? root.querySelector('#profile-cover-img') : document.getElementById('profile-cover-img');
            if (currentBanner) currentBanner.dataset.coverType = 'image';
            if (currentImg && data.cover_url) currentImg.src = data.cover_url;
            if (btnRemoveCustomCover) btnRemoveCustomCover.classList.remove('hidden');
            this.showToast(data.message || '', 'success');
          } else {
            this.showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          this.showToast('', 'error');
        } finally {
          coverInput.value = '';
        }
      });
    }
  }
}
