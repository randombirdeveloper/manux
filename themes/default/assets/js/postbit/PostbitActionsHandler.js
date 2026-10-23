import { PostbitNotificationHelper } from './PostbitNotificationHelper.js';

export class PostbitActionsHandler {
  static init() {
    if (PostbitActionsHandler._bound) {
      PostbitActionsHandler.handlePostAnchor();
      return;
    }
    PostbitActionsHandler._bound = true;
    PostbitActionsHandler.initDropdownDelegation();
    PostbitActionsHandler.initEditPostListener();
    PostbitActionsHandler.initDeletePostListener();
    PostbitActionsHandler.initThreadModerationListeners();
    PostbitActionsHandler.initReportPostListener();
    PostbitActionsHandler.handlePostAnchor();
    PostbitActionsHandler.setupPostbitTabs();
    PostbitActionsHandler.initViewportResize();
  }

  static initDropdownDelegation() {
    document.addEventListener('click', (e) => {
      const toggle = e.target.closest('.postbit__menu-dropdown .dropdown-toggle');
      if (toggle && !toggle.__headerBound) {
        e.stopPropagation();
        const parent = toggle.closest('.dropdown');
        if (!parent) return;
        const isExpanded = parent.classList.contains('is-active');
        document.querySelectorAll('.dropdown.is-active, .dropdown-menu.show').forEach((dd) => {
          dd.classList.remove('is-active', 'show');
        });
        if (!isExpanded) {
          parent.classList.add('is-active');
          const menuEl = parent.querySelector('.dropdown-menu');
          if (menuEl) menuEl.classList.add('show');
          toggle.setAttribute('aria-expanded', 'true');
        } else {
          toggle.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }

  static initEditPostListener() {
    document.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-action="edit-post"]');
      if (!editBtn) return;
      e.preventDefault();

      const postId = editBtn.dataset.postId;
      const editUrl = editBtn.dataset.editUrl || '';
      const currentContent = editBtn.dataset.postContent || '';
      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      const editTitle = editBtn.dataset.editTitle || '';
      const editSubmit = editBtn.dataset.editSubmit || swalConfig.swalConfirmYes || '';
      const editCancel = editBtn.dataset.editCancel || swalConfig.swalCancel || '';

      if (!postId || !editUrl || typeof Swal === 'undefined') return;

      const { value: updatedContent } = await Swal.fire({
        title: editTitle,
        input: 'textarea',
        inputValue: currentContent,
        showCancelButton: true,
        confirmButtonText: editSubmit,
        cancelButtonText: editCancel,
        inputValidator: (value) => {
          if (!value || !value.trim()) {
            return swalConfig.swalError || 'Required';
          }
        },
      });

      if (updatedContent && updatedContent.trim() !== currentContent.trim()) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
          const res = await fetch(editUrl, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf,
              'Accept': 'application/json',
            },
            body: JSON.stringify({ content: updatedContent.trim() }),
          });
          if (res.ok) {
            window.location.reload();
          }
        } catch (_) {}
      }
    });
  }

  static initThreadModerationListeners() {
    document.addEventListener('click', async (e) => {
      const pinBtn = e.target.closest('[data-action="toggle-thread-pin"]');
      const lockBtn = e.target.closest('[data-action="toggle-thread-lock"]');
      const delThreadBtn = e.target.closest('[data-action="delete-thread"]');
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      if (pinBtn || lockBtn) {
        e.preventDefault();
        const targetBtn = pinBtn || lockBtn;
        const url = targetBtn.dataset.pinUrl || targetBtn.dataset.lockUrl || '';
        if (!url) return;
        try {
          const res = await fetch(url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf,
              'Accept': 'application/json',
            },
          });
          if (res.ok) {
            window.location.reload();
          }
        } catch (_) {}
        return;
      }

      if (delThreadBtn) {
        e.preventDefault();
        const deleteUrl = delThreadBtn.dataset.deleteUrl || '';
        const redirectUrl = delThreadBtn.dataset.redirectUrl || '/threads';
        const confirmMsg = delThreadBtn.dataset.confirm || '';
        const confirmBtnText = delThreadBtn.dataset.swalConfirmText || '';
        const cancelBtnText = delThreadBtn.dataset.swalCancelText || '';
        if (!deleteUrl) return;

        if (typeof Swal !== 'undefined' && confirmMsg) {
          const result = await Swal.fire({
            title: confirmMsg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: confirmBtnText,
            cancelButtonText: cancelBtnText,
            confirmButtonColor: '#e11d48',
          });
          if (!result.isConfirmed) return;
        }

        try {
          const res = await fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf,
              'Accept': 'application/json',
            },
          });
          if (res.ok) {
            window.location.href = redirectUrl;
          }
        } catch (_) {}
      }
    });
  }

  static initDeletePostListener() {
    document.addEventListener('click', async (e) => {
      const delBtn = e.target.closest('[data-action="delete-post"]');
      if (!delBtn) return;
      e.preventDefault();

      const postId = delBtn.dataset.postId;
      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      const confirmMsg = delBtn.dataset.confirm || delBtn.dataset.swalDeleteConfirm || swalConfig.swalDeleteConfirm || '';
      const confirmBtnText = delBtn.dataset.swalConfirmText || delBtn.dataset.swalDeleteBtn || swalConfig.swalDeleteBtn || '';
      const cancelBtnText = delBtn.dataset.swalCancelText || delBtn.dataset.swalCancelBtn || swalConfig.swalCancelBtn || '';
      const successMsg = delBtn.dataset.swalPostDeleted || swalConfig.swalPostDeleted || '';

      if (!postId) return;

      if (typeof Swal !== 'undefined') {
        const result = await Swal.fire({
          title: confirmMsg,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: confirmBtnText,
          cancelButtonText: cancelBtnText,
          confirmButtonColor: '#e11d48',
        });
        if (!result.isConfirmed) return;
      }

      const deleteUrl = delBtn.dataset.deleteUrl || '';
      if (!deleteUrl) return;
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        const res = await fetch(deleteUrl, {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json',
          },
        });
        if (res.ok) {
          const postElement = document.querySelector(`#post-${postId}`);
          if (postElement) {
            postElement.remove();
          }
          PostbitNotificationHelper.showToastNotification('success', successMsg);
        }
      } catch (_) {}
    });
  }

  static initReportPostListener() {
    document.addEventListener('click', async (e) => {
      const reportBtn = e.target.closest('[data-report-post]');
      if (!reportBtn) return;
      e.preventDefault();

      const postId = reportBtn.dataset.postId || reportBtn.dataset.reportPost;
      if (!postId) return;

      const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
      const reportTitle = reportBtn.dataset.reportTitle || swalConfig.swalReportTitle || '';
      const reportPlaceholder = reportBtn.dataset.reportPlaceholder || swalConfig.swalReportPlaceholder || '';
      const reportSubmit = reportBtn.dataset.reportSubmit || swalConfig.swalSendBtn || '';
      const reportCancel = reportBtn.dataset.reportCancel || swalConfig.swalCancelBtn || '';
      const reportRequired = reportBtn.dataset.reportRequired || swalConfig.swalReportValidation || '';
      const reportSuccess = reportBtn.dataset.reportSuccess || swalConfig.swalReportSuccess || '';
      const reportFail = reportBtn.dataset.reportFail || swalConfig.swalReportFail || '';

      if (typeof Swal !== 'undefined') {
        const { value: reason } = await Swal.fire({
          title: reportTitle,
          input: 'textarea',
          inputPlaceholder: reportPlaceholder,
          showCancelButton: true,
          confirmButtonText: reportSubmit,
          cancelButtonText: reportCancel,
          inputValidator: (value) => {
            if (!value || !value.trim()) {
              return reportRequired;
            }
          },
        });

        if (reason) {
          const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
          try {
            const reportsEndpoint = window.__appConfig?.api?.reports || '';
            if (!reportsEndpoint) return;
            const res = await fetch(reportsEndpoint, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
              },
              body: JSON.stringify({
                target_type: 'post',
                target_id: parseInt(postId, 10),
                reason: reason.trim(),
              }),
            });
            PostbitNotificationHelper.showToastNotification(res.ok ? 'success' : 'error', res.ok ? reportSuccess : reportFail);
          } catch (_) {}
        }
      }
    });
  }

  static handlePostAnchor() {
    const hash = window.location.hash;
    if (hash && hash.startsWith('#post-')) {
      const target = document.querySelector(hash);
      if (target) {
        setTimeout(() => {
          target.scrollIntoView({ behavior: 'smooth', block: 'center' });
          target.classList.add('post--highlighted');
          setTimeout(() => target.classList.remove('post--highlighted'), 2500);
        }, 150);
      }
    }
  }

  static initViewportResize() {
    if (typeof window !== 'undefined' && window.visualViewport) {
      window.visualViewport.addEventListener('resize', () => {
        const activeEl = document.activeElement;
        if (activeEl && (activeEl.id === 'thread-reply-textarea' || activeEl.tagName === 'TEXTAREA')) {
          activeEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      });
    }
  }

  static setupPostbitTabs() {
    const handlePostbitTabClick = (e) => {
      const btn = e.target.closest('[data-postbit-tab-btn]');
      if (!btn) return;
      e.preventDefault();

      const targetTab = btn.dataset.postbitTabBtn;
      const container = btn.closest('.postbit') || btn.closest('[data-postbit-tabs]');
      if (!container) return;

      const allButtons = container.querySelectorAll('[data-postbit-tab-btn]');
      allButtons.forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('postbit__tab-btn--active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });

      const allPanes = container.querySelectorAll('[data-postbit-pane]');
      allPanes.forEach((pane) => {
        const isTarget = pane.dataset.postbitPane === targetTab;
        pane.classList.toggle('postbit__tab-pane--active', isTarget);
        if (isTarget) {
          pane.removeAttribute('hidden');
        } else {
          pane.setAttribute('hidden', '');
        }
      });
    };

    const handlePostbitTabKeydown = (e) => {
      const btn = e.target.closest('[data-postbit-tab-btn]');
      if (!btn) return;

      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const nav = btn.closest('.postbit__tabs-nav');
        if (!nav) return;
        const buttons = Array.from(nav.querySelectorAll('[data-postbit-tab-btn]'));
        const index = buttons.indexOf(btn);
        if (index === -1) return;

        let nextIndex = e.key === 'ArrowRight' ? index + 1 : index - 1;
        if (nextIndex < 0) nextIndex = buttons.length - 1;
        if (nextIndex >= buttons.length) nextIndex = 0;

        buttons[nextIndex].focus();
        buttons[nextIndex].click();
      }
    };

    document.removeEventListener('click', handlePostbitTabClick);
    document.addEventListener('click', handlePostbitTabClick);
    document.removeEventListener('keydown', handlePostbitTabKeydown);
    document.addEventListener('keydown', handlePostbitTabKeydown);
  }
}
