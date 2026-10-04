import { getCsrfToken, showToast } from './ToastModalHelper.js';
import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';
import { UserSettingsGridNav } from './UserSettingsGridNav.js';

export const setupPresetImageLoaders = (container) => UserSettingsDomUtils.setupPresetImageLoaders(container);
export const setupGrid2dNavigation = (container, options) => UserSettingsGridNav.setupGrid2dNavigation(container, options);

export class AvatarPresetsManager {
  constructor(scope = document) {
    this.scope = scope;
    this.chunkSize = 24;
    this.renderedCount = this.chunkSize;
    this.matchingAvatars = [];
  }

  renderChunks() {
    this.matchingAvatars.forEach((item, index) => {
      if (index < this.renderedCount) {
        item.classList.remove('preset-chunk-hidden');
      } else {
        item.classList.add('preset-chunk-hidden');
      }
    });
  }

  filterAvatars() {
    const root = this.scope.querySelector ? this.scope : document;
    const activeTab = root.querySelector('.avatar-preset-tab-btn.is-active');
    const gender = activeTab ? (activeTab.dataset.gender || 'male') : 'male';
    const searchInput = root.querySelector('#appearance-avatar-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const items = root.querySelectorAll('#avatar-presets-container .avatar-preset-item');
    this.matchingAvatars = [];

    items.forEach((item) => {
      const matchGender = item.dataset.gender === gender;
      const name = (item.dataset.name || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.slug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || name.includes(query) || slug.includes(query);

      if (matchGender && matchQuery) {
        item.classList.remove('hidden');
        this.matchingAvatars.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    this.renderedCount = this.chunkSize;
    this.renderChunks();

    const container = root.querySelector('#avatar-presets-container');
    if (container) {
      container.scrollTop = 0;
      setupPresetImageLoaders(container);
      setupGrid2dNavigation(container, {
        getMatchingItems: () => this.matchingAvatars,
        getRenderedCount: () => this.renderedCount,
        setRenderedCount: (count) => { this.renderedCount = count; },
        renderChunks: () => this.renderChunks(),
        chunkSize: this.chunkSize,
        itemSelector: '.avatar-preset-select-btn',
      });
      if (container.dataset.scrollBound !== '1') {
        container.dataset.scrollBound = '1';
        container.addEventListener('scroll', () => {
          if (container.scrollTop + container.clientHeight >= container.scrollHeight - 80) {
            if (this.renderedCount < this.matchingAvatars.length) {
              this.renderedCount = Math.min(this.renderedCount + this.chunkSize, this.matchingAvatars.length);
              this.renderChunks();
            }
          }
        }, { passive: true });
      }
    }

    const emptyEl = root.querySelector('#appearance-avatar-empty');
    if (emptyEl) {
      if (this.matchingAvatars.length === 0) {
        emptyEl.classList.remove('hidden');
      } else {
        emptyEl.classList.add('hidden');
      }
    }
  }

  switchAvatarTab(gender, btn) {
    if (!gender) return;
    const root = this.scope.querySelector ? this.scope : document;
    const allTabs = root.querySelectorAll('.avatar-preset-tab-btn');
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
      const targetBtn = root.querySelector(`.avatar-preset-tab-btn[data-gender="${gender}"]`);
      if (targetBtn) {
        targetBtn.classList.remove('btn--outline');
        targetBtn.classList.add('btn--primary', 'is-active');
        targetBtn.setAttribute('aria-selected', 'true');
      }
    }

    this.filterAvatars();
    const container = root.querySelector('#avatar-presets-container') || document.getElementById('avatar-presets-container');
    if (container) container.scrollTop = 0;
  }

  setupAvatarSelection(root) {
    let avatarSearchTimer = null;
    let avatarSearchRaf = null;
    const scheduleFilterAvatars = () => {
      if (avatarSearchTimer) clearTimeout(avatarSearchTimer);
      avatarSearchTimer = setTimeout(() => {
        if (avatarSearchRaf) cancelAnimationFrame(avatarSearchRaf);
        avatarSearchRaf = requestAnimationFrame(() => this.filterAvatars());
      }, 75);
    };

    const avatarSearchInput = (this.scope.querySelector ? this.scope : document).querySelector('#appearance-avatar-search');
    const avatarSearchClear = (this.scope.querySelector ? this.scope : document).querySelector('#appearance-avatar-search-clear');
    if (avatarSearchInput && avatarSearchInput.dataset.bound !== '1') {
      avatarSearchInput.dataset.bound = '1';
      avatarSearchInput.addEventListener('input', () => {
        if (avatarSearchClear) {
          avatarSearchClear.classList.toggle('hidden', !avatarSearchInput.value);
        }
        scheduleFilterAvatars();
      });
    }
    if (avatarSearchClear && avatarSearchClear.dataset.bound !== '1') {
      avatarSearchClear.dataset.bound = '1';
      avatarSearchClear.addEventListener('click', () => {
        if (avatarSearchInput) {
          avatarSearchInput.value = '';
          avatarSearchClear.classList.add('hidden');
          this.filterAvatars();
          avatarSearchInput.focus();
        }
      });
    }

    root.querySelectorAll('.avatar-preset-tab-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const gender = btn.dataset.gender || btn.dataset.target?.replace('avatar-tab-', '') || 'male';
        this.switchAvatarTab(gender, btn);
      });
    });

    root.querySelectorAll('.avatar-preset-select-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';

      btn.addEventListener('mouseenter', () => {
        const name = btn.dataset.presetName;
        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && name) {
          activeNameSpan.dataset.previousName = activeNameSpan.textContent;
          activeNameSpan.textContent = name;
        }
      });

      btn.addEventListener('mouseleave', () => {
        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && activeNameSpan.dataset.previousName) {
          activeNameSpan.textContent = activeNameSpan.dataset.previousName;
          delete activeNameSpan.dataset.previousName;
        }
      });

      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        const endpoint = btn.dataset.endpoint;
        const name = btn.dataset.presetName || '';
        if (!slug || !endpoint) return;

        root.querySelectorAll('.avatar-preset-select-btn').forEach((b) => {
          b.classList.remove('is-active', 'border-primary', 'ring-2', 'ring-primary/40');
          b.classList.add('border-base-300');
          const badge = b.querySelector('.avatar-preset-check-badge');
          if (badge) badge.remove();
        });

        btn.classList.remove('border-base-300');
        btn.classList.add('is-active', 'border-primary');

        const checkBadge = document.createElement('span');
        checkBadge.className = 'avatar-preset-check-badge';
        checkBadge.innerHTML = '<i class="fa-solid fa-check"></i>';
        btn.appendChild(checkBadge);

        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && name) {
          activeNameSpan.textContent = name;
          delete activeNameSpan.dataset.previousName;
        }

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
            const preview = document.getElementById('appearance-avatar-preview');
            const fallback = document.getElementById('appearance-avatar-fallback');
            if (preview && data.avatar_url) {
              preview.src = data.avatar_url;
              preview.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');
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
