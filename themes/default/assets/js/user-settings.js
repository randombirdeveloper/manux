import { UserSettingsAvatarPicker } from './settings/UserSettingsAvatarPicker.js';
import { UserSettingsBannerPicker } from './settings/UserSettingsBannerPicker.js';
import { UserSettingsFormActions } from './settings/UserSettingsFormActions.js';

export const initUserSettings = (scope = document) => {
  const root = scope.querySelector ? scope : document;
  UserSettingsFormActions.init(root, scope);
  UserSettingsAvatarPicker.init(root, scope);
  UserSettingsBannerPicker.init(root, scope);
};

if (typeof window !== 'undefined') {
  window.initUserSettings = initUserSettings;
  window.switchAvatarPresetTab = (gender, btn) => UserSettingsAvatarPicker.switchAvatarTab(gender, btn, document);
  window.switchCoverPresetTab = (tab, btn) => UserSettingsBannerPicker.switchCoverTab(tab, btn, document);
  window.switchBannerCategoryTab = (category, btn) => UserSettingsBannerPicker.switchBannerCategory(category, btn, document);
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initUserSettings());
  } else {
    initUserSettings();
  }
  document.addEventListener('htmx:after:swap', (event) => initUserSettings((event.detail?.ctx?.target ?? event.target) instanceof Element ? (event.detail?.ctx?.target ?? event.target) : document));
  document.addEventListener('htmx:after:settle', (event) => initUserSettings((event.detail?.ctx?.target ?? event.target) instanceof Element ? (event.detail?.ctx?.target ?? event.target) : document));
  document.addEventListener('htmx:after:init', () => initUserSettings());
  document.addEventListener('app:historyRestored', () => initUserSettings());

  document.addEventListener('click', (e) => {
    const tabBtn = e.target.closest('.avatar-preset-tab-btn');
    if (tabBtn) {
      const gender = tabBtn.dataset.gender || tabBtn.dataset.target?.replace('avatar-tab-', '');
      if (gender && typeof window !== 'undefined' && typeof window.switchAvatarPresetTab === 'function') {
        e.preventDefault();
        window.switchAvatarPresetTab(gender, tabBtn);
      }
      return;
    }
    const coverTabBtn = e.target.closest('.cover-preset-tab-btn');
    if (coverTabBtn) {
      const tab = coverTabBtn.dataset.tab;
      if (tab && typeof window !== 'undefined' && typeof window.switchCoverPresetTab === 'function') {
        e.preventDefault();
        window.switchCoverPresetTab(tab, coverTabBtn);
      }
      return;
    }
    const bannerFilterBtn = e.target.closest('.banner-filter-btn');
    if (bannerFilterBtn) {
      const category = bannerFilterBtn.dataset.category || 'all';
      e.preventDefault();
      if (typeof window !== 'undefined' && typeof window.switchBannerCategoryTab === 'function') {
        window.switchBannerCategoryTab(category, bannerFilterBtn);
      }
    }
  });
}
