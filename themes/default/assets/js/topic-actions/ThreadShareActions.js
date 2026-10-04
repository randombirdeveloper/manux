export class ThreadShareActions {
  static closeAllShareDropdowns(except = null) {
    document.querySelectorAll('.thread-share-dropdown').forEach((d) => {
      if (d !== except) {
        d.setAttribute('hidden', '');
        const parentBtn = d.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
        if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  static handleToggleShare(shareToggleBtn) {
    const wrap = shareToggleBtn.closest('.thread-share-wrap') || shareToggleBtn.parentElement;
    const dropdown = wrap?.querySelector('.thread-share-dropdown');
    if (dropdown) {
      const isHidden = dropdown.hasAttribute('hidden');
      ThreadShareActions.closeAllShareDropdowns(dropdown);
      if (isHidden) {
        dropdown.removeAttribute('hidden');
        shareToggleBtn.setAttribute('aria-expanded', 'true');
      } else {
        dropdown.setAttribute('hidden', '');
        shareToggleBtn.setAttribute('aria-expanded', 'false');
      }
    }
  }

  static async handleCopyShareUrl(copyShareBtn) {
    const url = copyShareBtn.dataset.url || window.location.href;
    const copiedMsg = copyShareBtn.dataset.copiedMsg || document.querySelector('[data-swal-config]')?.dataset?.swalCopied || '';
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
      if (typeof window.Swal !== 'undefined' && copiedMsg) {
        window.Swal.fire({
          icon: 'success',
          title: copiedMsg,
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 2500,
        });
      }
    } catch (_) {}

    const dropdown = copyShareBtn.closest('.thread-share-dropdown');
    if (dropdown) {
      dropdown.setAttribute('hidden', '');
      const parentBtn = dropdown.closest('.thread-share-wrap')?.querySelector('[data-action="toggle-share-menu"]');
      if (parentBtn) parentBtn.setAttribute('aria-expanded', 'false');
    }
  }
}
