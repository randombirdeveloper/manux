import { initMentionAutocomplete } from '../mention-autocomplete.js';
import { PostbitNotificationHelper } from './PostbitNotificationHelper.js';
import { PostbitReplyPreview } from './PostbitReplyPreview.js';

export class PostbitReplyEditor {
  static setupReplyEditor() {
    const replyTextarea = document.querySelector('#thread-reply-textarea');
    if (replyTextarea && typeof initMentionAutocomplete === 'function') {
      initMentionAutocomplete('#thread-reply-textarea');
    }
    const replyForm = document.querySelector('#reply-form');
    const threadEl = document.querySelector('[data-thread-id]');
    const explicitThreadId = replyForm?.dataset?.threadId || threadEl?.dataset?.threadId;
    const threadIdMatch = window.location.pathname.match(/\/(?:threads|konu|thema|thread)\/(\d+)/);
    const threadId = explicitThreadId || (threadIdMatch ? threadIdMatch[1] : 'current');
    const userIdMeta = document.querySelector('meta[name="user-id"]');
    const currentUserId = userIdMeta ? (userIdMeta.getAttribute('content') || '0') : '0';
    const tenantMeta = document.querySelector('meta[name="tenant-id"]');
    const tenantId = tenantMeta ? (tenantMeta.getAttribute('content') || '0') : '0';
    const tenantPrefix = tenantId !== '0' && tenantId !== '' ? `t${tenantId}_` : '';
    const draftOwner = currentUserId === '0' ? 'guest' : `u${currentUserId}`;
    const draftStorageKey = `forum_reply_draft_${tenantPrefix}${draftOwner}_thread_${threadId}`;

    let previewDebounceTimer = null;

    if (replyTextarea && (!replyTextarea.__draftBound || !replyTextarea.dataset.draftBound)) {
      const alreadyBound = !!replyTextarea.__draftBound;
      replyTextarea.__draftBound = true;
      replyTextarea.dataset.draftBound = 'true';
      const savedDraft = localStorage.getItem(draftStorageKey);
      if (savedDraft && !replyTextarea.value.trim()) {
        replyTextarea.value = savedDraft;
      }

      if (!alreadyBound) {
        replyTextarea.addEventListener('input', () => {
          const container = document.querySelector('#reply-form-status-container');
          if (container && replyTextarea.value.trim()) {
            container.innerHTML = '';
          }
          const val = replyTextarea.value;
          if (val.trim()) {
            localStorage.setItem(draftStorageKey, val);
          } else {
            localStorage.removeItem(draftStorageKey);
          }

          const previewBox = document.querySelector('#reply-preview-box');
          if (previewBox && !previewBox.classList.contains('hidden') && !previewBox.hidden) {
            clearTimeout(previewDebounceTimer);
            previewDebounceTimer = setTimeout(() => {
              PostbitReplyPreview.renderReplyPreview(previewBox, val.trim());
            }, 250);
          }
        });
      }
    }

    const attachmentsInput = document.querySelector('#reply-attachments-input') || document.querySelector('#reply-attachments');
    const attachmentsNamesContainer = document.querySelector('#reply-attachments-names');
    if (attachmentsInput && attachmentsNamesContainer && !attachmentsInput.__bound) {
      attachmentsInput.__bound = true;
      attachmentsInput.addEventListener('change', () => {
        attachmentsNamesContainer.innerHTML = '';
        if (!attachmentsInput.files || attachmentsInput.files.length === 0) return;

        Array.from(attachmentsInput.files).forEach((file) => {
          const span = document.createElement('span');
          span.className = 'reply-editor__file-pill inline-flex items-center gap-1.5';
          const sizeKb = Math.round(file.size / 1024);
          const sizeStr = sizeKb > 1024 ? `${(sizeKb / 1024).toFixed(1)} MB` : `${sizeKb} KB`;
          const icon = document.createElement('i');
          icon.className = 'fa-solid fa-paperclip text-xs text-muted';
          span.appendChild(icon);
          span.appendChild(document.createTextNode(` ${file.name} (${sizeStr})`));
          attachmentsNamesContainer.appendChild(span);
        });
      });
    }

    if (replyForm && !replyForm.__submitBound) {
      replyForm.__submitBound = true;
      replyForm.addEventListener('submit', (e) => PostbitReplyEditor.handleReplySubmit(e, replyForm, draftStorageKey));
      document.addEventListener('guest:nickname-saved', (evt) => {
        const nick = evt.detail?.nickname;
        if (nick) {
          const inp = replyForm.querySelector('input[name="guest_nickname"]');
          if (inp) {
            inp.value = nick;
          }
        }
      });
    }
  }

  static async handleReplySubmit(e, replyForm, draftStorageKey) {
    const submitBtn = replyForm.querySelector('#reply-submit-btn') || replyForm.querySelector('button[type="submit"]');
    if (replyForm.dataset.submitting === 'true') {
      e.preventDefault();
      return;
    }

    const textarea = replyForm.querySelector('#thread-reply-textarea');
    const emptyReplyMsg = replyForm.dataset.swalEmptyReply || '';
    const submittingLabel = replyForm.dataset.submittingLabel || submitBtn?.dataset.submittingLabel || '';
    const replyFailedMsg = replyForm.dataset.swalReplyFailed || '';
    const threadLockedTitle = replyForm.dataset.swalThreadLockedTitle || '';
    const threadLockedMsg = replyForm.dataset.swalThreadLockedMsg || '';
    const threadLockedShort = replyForm.dataset.swalThreadLockedShort || '';
    const threadLockedConfirm = replyForm.dataset.swalThreadLockedConfirm || '';
    const replyErrorMsg = replyForm.dataset.swalReplyError || '';
    const connectionErrorMsg = replyForm.dataset.swalConnectionError || '';

    if (textarea && !textarea.value.trim()) {
      e.preventDefault();
      const warningText = emptyReplyMsg || (document.documentElement.lang === 'en' ? 'Please enter a reply text.' : (document.documentElement.lang === 'de' ? 'Bitte geben Sie einen Antworttext ein.' : 'Lütfen bir yanıt metni girin.'));
      PostbitNotificationHelper.showStatusCard('warning', warningText);
      PostbitNotificationHelper.showToastNotification('warning', warningText);
      textarea.focus();
      return;
    }

    const guestNicknameInput = replyForm.querySelector('input[name="guest_nickname"]');
    const isGuestRequired = replyForm.dataset.requireGuestNickname === 'true' || !!guestNicknameInput;
    if (isGuestRequired && guestNicknameInput && (!guestNicknameInput.value.trim() || guestNicknameInput.value.trim().length < 3)) {
      e.preventDefault();
      const guestModal = document.getElementById('guest-nickname-modal');
      if (guestModal) {
        guestModal.classList.remove('hidden');
        const modalInput = document.getElementById('modal-guest-nickname-input');
        if (modalInput) {
          modalInput.focus();
          modalInput.select();
        }
        return;
      }
      guestNicknameInput.focus();
      return;
    }

    e.preventDefault();
    replyForm.dataset.submitting = 'true';

    let originalBtnText = '';
    if (submitBtn) {
      submitBtn.disabled = true;
      originalBtnText = submitBtn.innerHTML;
      submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> ${submittingLabel}`;
    }

    const formData = new FormData(replyForm);
    const actionUrl = replyForm.action;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    try {
      const response = await fetch(actionUrl, {
        method: 'POST',
        body: formData,
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf,
        },
      });

      if (response.status === 422) {
        let errorData = null;
        try {
          errorData = await response.json();
        } catch (_) {}

        const errorCode = errorData?.code || errorData?.error?.code || errorData?.data?.code || '';
        const errorMsg = (typeof errorData?.error === 'string' ? errorData.error : errorData?.error?.message) || errorData?.message || replyFailedMsg;

        replyForm.dataset.submitting = 'false';
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnText;
        }

        if (errorCode === 'guest_nickname_required' || errorCode === 'guest_nickname_invalid') {
          const guestModal = document.getElementById('guest-nickname-modal');
          if (guestModal) {
            guestModal.classList.remove('hidden');
            const feedback = document.getElementById('guest-nickname-feedback');
            if (feedback && errorMsg) {
              const msgEl = feedback.querySelector('.status-card__message') || feedback;
              msgEl.textContent = errorMsg;
              feedback.classList.remove('hidden');
            }
            const modalInput = document.getElementById('modal-guest-nickname-input');
            if (modalInput) {
              modalInput.focus();
              modalInput.select();
            }
            return;
          }
        }

        if (errorCode === 'thread_locked') {
          PostbitNotificationHelper.showStatusCard('warning', threadLockedTitle, threadLockedMsg);
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: threadLockedTitle,
              text: threadLockedMsg,
              confirmButtonText: threadLockedConfirm,
            });
          } else {
            PostbitNotificationHelper.showToastNotification('warning', threadLockedTitle, threadLockedShort);
          }
          return;
        }

        PostbitNotificationHelper.showStatusCard('danger', errorMsg);
        PostbitNotificationHelper.showToastNotification('error', errorMsg);
        return;
      }

      if (response.redirected) {
        localStorage.removeItem(draftStorageKey);
        window.location.href = response.url;
        return;
      }

      if (response.ok) {
        localStorage.removeItem(draftStorageKey);
        const redirectHeader = response.headers.get('Location');
        if (redirectHeader) {
          window.location.href = redirectHeader;
        } else {
          window.location.reload();
        }
        return;
      }

      replyForm.dataset.submitting = 'false';
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
      }

      PostbitNotificationHelper.showStatusCard('danger', replyErrorMsg);
      PostbitNotificationHelper.showToastNotification('error', replyErrorMsg);
    } catch (_) {
      replyForm.dataset.submitting = 'false';
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
      }

      PostbitNotificationHelper.showStatusCard('danger', connectionErrorMsg);
      PostbitNotificationHelper.showToastNotification('error', connectionErrorMsg);
    }
  }
}
