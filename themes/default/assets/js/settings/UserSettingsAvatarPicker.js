import { UserSettingsDomUtils } from './UserSettingsDomUtils.js';
import { UserSettingsGridNav } from './UserSettingsGridNav.js';

export class UserSettingsAvatarPicker {
  static matchingAvatars = [];
  static avatarRendered = 24;

  static filterAvatars(root) {
    const activeTab = root.querySelector('.avatar-preset-tab-btn.is-active');
    const gender = activeTab ? (activeTab.dataset.gender || 'male') : 'male';
    const searchInput = root.querySelector('#appearance-avatar-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const items = root.querySelectorAll('#avatar-presets-container .avatar-preset-item');
    UserSettingsAvatarPicker.matchingAvatars = [];

    items.forEach((item) => {
      const matchGender = item.dataset.gender === gender;
      const name = (item.dataset.name || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.slug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || name.includes(query) || slug.includes(query);
      if (matchGender && matchQuery) {
        item.classList.remove('hidden');
        UserSettingsAvatarPicker.matchingAvatars.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    UserSettingsAvatarPicker.avatarRendered = 24;
    UserSettingsAvatarPicker.matchingAvatars.forEach((it, idx) => {
      it.classList.toggle('preset-chunk-hidden', idx >= UserSettingsAvatarPicker.avatarRendered);
    });

    const container = root.querySelector('#avatar-presets-container');
    if (container) {
      UserSettingsDomUtils.setupPresetImageLoaders(container);
      UserSettingsGridNav.setupGrid2dNavigation(container, {
        getMatchingItems: () => UserSettingsAvatarPicker.matchingAvatars,
        getRenderedCount: () => UserSettingsAvatarPicker.avatarRendered,
        setRenderedCount: (c) => { UserSettingsAvatarPicker.avatarRendered = c; },
        renderChunks: () => UserSettingsAvatarPicker.matchingAvatars.forEach((it, idx) => {
          it.classList.toggle('preset-chunk-hidden', idx >= UserSettingsAvatarPicker.avatarRendered);
        }),
        chunkSize: 24,
      });
    }

    const emptyEl = root.querySelector('#appearance-avatar-empty');
    if (emptyEl) {
      emptyEl.classList.toggle('hidden', UserSettingsAvatarPicker.matchingAvatars.length > 0);
    }
  }

  static switchAvatarTab(gender, btn, root) {
    if (!gender) return;
    root.querySelectorAll('.avatar-preset-tab-btn').forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });
    const target = btn || root.querySelector(`.avatar-preset-tab-btn[data-gender="${gender}"]`);
    if (target) {
      target.classList.remove('btn--outline');
      target.classList.add('btn--primary', 'is-active');
      target.setAttribute('aria-selected', 'true');
    }
    UserSettingsAvatarPicker.filterAvatars(root);
    const container = root.querySelector('#avatar-presets-container');
    if (container) container.scrollTop = 0;
  }

  static init(root, scope) {
    root.querySelectorAll('.avatar-preset-tab-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        UserSettingsAvatarPicker.switchAvatarTab(
          btn.dataset.gender || btn.dataset.target?.replace('avatar-tab-', '') || 'male',
          btn,
          root
        );
      });
    });

    root.querySelectorAll('.avatar-preset-select-btn').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        const endpoint = btn.dataset.endpoint;
        const name = btn.dataset.presetName || '';
        if (!slug || !endpoint) return;

        root.querySelectorAll('.avatar-preset-select-btn').forEach((b) => {
          b.classList.remove('is-active', 'border-primary');
          b.classList.add('border-base-300');
          b.querySelector('.avatar-preset-check-badge')?.remove();
        });
        btn.classList.remove('border-base-300');
        btn.classList.add('is-active', 'border-primary');
        const checkBadge = document.createElement('span');
        checkBadge.className = 'avatar-preset-check-badge';
        checkBadge.textContent = '✓';
        btn.appendChild(checkBadge);

        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && name) activeNameSpan.textContent = name;

        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': UserSettingsDomUtils.getCsrfToken(),
            },
            body: JSON.stringify({ preset: slug, csrf_token: UserSettingsDomUtils.getCsrfToken() }),
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            UserSettingsDomUtils.showToast(data.message, 'success', scope);
            const preview = document.getElementById('appearance-avatar-preview');
            const fallback = document.getElementById('appearance-avatar-fallback');
            if (preview && data.avatar_url) {
              preview.src = data.avatar_url;
              preview.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');
          } else {
            UserSettingsDomUtils.showToast(data.error || data.message, 'error', scope);
          }
        } catch (err) {
          UserSettingsDomUtils.showToast(err.message, 'error', scope);
        }
      });
    });

    const avatarContainer = root.querySelector('#avatar-presets-container');
    if (avatarContainer) {
      UserSettingsAvatarPicker.filterAvatars(root);
      UserSettingsDomUtils.setupPresetImageLoaders(avatarContainer);
    }
  }
}
