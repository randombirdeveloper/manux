import { PostbitNotificationHelper } from './PostbitNotificationHelper.js';

export class PostbitShareHandler {
  static init() {
    PostbitShareHandler.initShareMenu();
    PostbitShareHandler.initPermalinkCopy();
    PostbitShareHandler.initShareUrlCopy();
    PostbitShareHandler.initNativeShare();
    PostbitShareHandler.initSignatureToggle();
  }

  static initShareMenu() {
    document.addEventListener('click', (e) => {
      const shareToggleBtn = e.target.closest('[data-action="toggle-share-menu"]');
      if (shareToggleBtn) {
        e.preventDefault();
        e.stopPropagation();
        const wrap = shareToggleBtn.closest('.thread-share-wrap') || shareToggleBtn.parentElement;
        const dropdown = wrap?.querySelector('.thread-share-dropdown');
        if (dropdown) {
          const isHidden = dropdown.hasAttribute('hidden');
          document.querySelectorAll('.thread-share-dropdown').forEach((d) => {
            if (d !== dropdown) {
              d.setAttribute('hidden', '');
              const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
              if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
            }
          });
          if (isHidden) {
            dropdown.removeAttribute('hidden');
            shareToggleBtn.setAttribute('aria-expanded', 'true');
          } else {
            dropdown.setAttribute('hidden', '');
            shareToggleBtn.setAttribute('aria-expanded', 'false');
          }
        }
        return;
      }

      if (!e.target.closest('.thread-share-wrap')) {
        document.querySelectorAll('.thread-share-dropdown:not([hidden])').forEach((d) => {
          d.setAttribute('hidden', '');
          const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
          if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
        });
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.thread-share-dropdown:not([hidden])').forEach((d) => {
          d.setAttribute('hidden', '');
          const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
          if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
        });
      }
    });
  }

  static initPermalinkCopy() {
    document.addEventListener('click', async (e) => {
      const permalinkBtn = e.target.closest('[data-action="copy-permalink"], .postbit__permalink');
      if (!permalinkBtn) return;
      e.preventDefault();
      const href = permalinkBtn.getAttribute('href') || '';
      const postId = permalinkBtn.dataset.postId || '';
      const targetHash = href.startsWith('#') && href.length > 1 ? href : (postId !== '' ? `#post-${postId}` : '');
      let fullUrl = window.location.href;
      try {
        if (targetHash) {
          fullUrl = new URL(targetHash, window.location.href).href;
        }
      } catch (_) {
        fullUrl = window.location.href.split('#')[0] + (targetHash || '');
      }
      const copiedMsg = permalinkBtn.dataset.copiedMsg || (document.documentElement.lang === 'en' ? 'Link copied to clipboard!' : (document.documentElement.lang === 'de' ? 'Link in die Zwischenablage kopiert!' : 'Bağlantı panoya kopyalandı!'));
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(fullUrl);
        } else {
          const dummy = document.createElement('input');
          document.body.appendChild(dummy);
          dummy.value = fullUrl;
          dummy.select();
          document.execCommand('copy');
          document.body.removeChild(dummy);
        }
        PostbitNotificationHelper.showToastNotification('success', copiedMsg);
      } catch (_) {}
      if (targetHash && targetHash !== '#') {
        try {
          history.pushState(null, '', targetHash);
        } catch (_) {
          window.location.hash = targetHash;
        }
        const targetEl = document.querySelector(targetHash);
        if (targetEl) {
          if (typeof targetEl.scrollIntoView === 'function') {
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
          targetEl.classList.remove('postbit--highlighted');
          void targetEl.offsetWidth;
          targetEl.classList.add('postbit--highlighted');
        }
      }
    });
  }

  static initShareUrlCopy() {
    document.addEventListener('click', async (e) => {
      const copyShareBtn = e.target.closest('[data-action="copy-share-url"]');
      if (!copyShareBtn) return;
      e.preventDefault();
      const url = copyShareBtn.dataset.url || window.location.href;
      const copiedMsg = copyShareBtn.dataset.copiedMsg || (document.documentElement.lang === 'en' ? 'Link copied!' : (document.documentElement.lang === 'de' ? 'Link kopiert!' : 'Bağlantı kopyalandı!'));
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(url);
        } else {
          const dummy = document.createElement('input');
          document.body.appendChild(dummy);
          dummy.value = url;
          dummy.select();
          document.execCommand('copy');
          document.body.removeChild(dummy);
        }
        PostbitNotificationHelper.showToastNotification('success', copiedMsg);
      } catch (_) {}
      const dropdown = copyShareBtn.closest('.thread-share-dropdown');
      if (dropdown) {
        dropdown.setAttribute('hidden', '');
        const parentBtn = dropdown.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  static initNativeShare() {
    document.addEventListener('click', async (e) => {
      const shareBtn = e.target.closest('[data-action="share"]');
      if (!shareBtn) return;
      e.preventDefault();

      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      const url = shareBtn.dataset.url || window.location.href;
      const title = document.title || '';
      const copiedMsg = shareBtn.dataset.copiedMsg || swalConfig.swalCopiedMsg || '';
      const shareTitle = swalConfig.swalShareTitle || '';
      const shareText = swalConfig.swalShareText || '';
      const closeBtnText = swalConfig.swalClose || '';

      if (navigator.share) {
        try {
          await navigator.share({
            title: title,
            url: url,
          });
          return;
        } catch (shareErr) {
          if (shareErr.name === 'AbortError') return;
        }
      }

      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(url);
        } else {
          const dummy = document.createElement('input');
          document.body.appendChild(dummy);
          dummy.value = url;
          dummy.select();
          document.execCommand('copy');
          document.body.removeChild(dummy);
        }
        PostbitNotificationHelper.showToastNotification('success', copiedMsg);
      } catch (_) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            title: shareTitle,
            text: shareText,
            input: 'text',
            inputValue: url,
            confirmButtonText: closeBtnText,
            inputAttributes: {
              readonly: 'readonly',
              autofocus: 'autofocus',
            },
          });
        }
      }
    });
  }

  static initSignatureToggle() {
    document.addEventListener('click', (e) => {
      const toggleBtn = e.target.closest('[data-action="toggle-signature"]');
      if (!toggleBtn) return;
      e.preventDefault();

      const targetSelector = toggleBtn.dataset.target;
      if (!targetSelector) return;
      const sigElement = document.querySelector(targetSelector);
      if (!sigElement) return;

      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      const isExpanded = sigElement.classList.toggle('is-expanded');
      const expandLabel = toggleBtn.dataset.expandLabel || swalConfig.labelExpandSig || '';
      const collapseLabel = toggleBtn.dataset.collapseLabel || swalConfig.labelCollapseSig || '';

      toggleBtn.textContent = isExpanded ? collapseLabel : expandLabel;
      toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
    });
  }
}
