import { showSocialToast } from './profile/social-toast.js';
import { FollowManager } from './profile/FollowManager.js';
import { FriendActions } from './profile/FriendActions.js';
import { PrivacySettings } from './profile/PrivacySettings.js';
import { CoverPicker } from './profile/CoverPicker.js';
import { AvatarUpload } from './profile/AvatarUpload.js';
import { AvatarPickerModal } from './profile/AvatarPickerModal.js';

const followManager = new FollowManager(showSocialToast);
const friendActions = new FriendActions(showSocialToast);
const privacySettings = new PrivacySettings(showSocialToast);
const coverPicker = new CoverPicker(showSocialToast);
const avatarUpload = new AvatarUpload(showSocialToast);
const avatarPickerModal = new AvatarPickerModal(showSocialToast);

export const initProfileSocial = (scope = document) => {
  const root = scope?.querySelector ? scope : document;

  followManager.setup(root);
  friendActions.setup(root);
  privacySettings.setup(root);
  coverPicker.setup(root);
  avatarUpload.setup(root);
  avatarPickerModal.setup(root);
};

if (typeof window !== 'undefined') {
  window.initProfileSocial = initProfileSocial;
  window.switchProfileCoverTab = (tab, btn) => coverPicker.switchProfileCoverTab(tab, btn, document);
  window.switchProfileBannerFilter = (category, btn) => coverPicker.switchProfileBannerFilter(category, btn, document);
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initProfileSocial());
  } else {
    initProfileSocial();
  }
  document.addEventListener('app:pageReady', (e) => initProfileSocial(e.detail?.rootElement instanceof Element ? e.detail.rootElement : document));
  document.addEventListener('htmx:after:swap', (e) => initProfileSocial((e.detail?.ctx?.target ?? e.target) instanceof Element ? (e.detail?.ctx?.target ?? e.target) : document));
  document.addEventListener('htmx:after:settle', (e) => initProfileSocial((e.detail?.ctx?.target ?? e.target) instanceof Element ? (e.detail?.ctx?.target ?? e.target) : document));
  document.addEventListener('htmx:after:init', () => initProfileSocial());
  document.addEventListener('app:historyRestored', () => initProfileSocial());
}
