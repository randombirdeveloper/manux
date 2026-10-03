import './user-hover-card.js';
import './postbit-layout.js';
import './dm-chat-bridge.js';
import { initMentionAutocomplete } from './mention-autocomplete.js';
import { initTopicActions } from './topic-actions.js';
import './postbit-actions.js';
(() => {
  if (typeof initTopicActions !== 'undefined') {
    initTopicActions();
  }
  if (window.__postbitScriptLoaded) {
    if (window.initPostbit) {
      window.initPostbit();
    }
    return;
  }
  window.__postbitScriptLoaded = true;

  const showStatusCard = (type, title, message = '') => {
    let container = document.querySelector('#reply-form-status-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'reply-form-status-container';
      container.className = 'w-full mb-3';
      const form = document.querySelector('#reply-form');
      if (form) {
        form.prepend(container);
      }
    }
    const iconClass = type === 'warning' ? 'fa-solid fa-triangle-exclamation' : (type === 'danger' || type === 'error' ? 'fa-solid fa-circle-exclamation' : (type === 'success' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-info'));
    const variantClass = type === 'error' ? 'danger' : type;
    const safeTitle = String(title || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const safeMsg = String(message || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const contentHtml = safeMsg
      ? `${safeTitle ? `<h4 class="status-card__title">${safeTitle}</h4>` : ''}<p class="status-card__message">${safeMsg}</p>`
      : `<p class="status-card__message">${safeTitle}</p>`;

    container.innerHTML = `
      <div class="card status-card status-card--${variantClass} status-card--compact status-card--motion w-full mb-2" role="alert">
        <div class="status-card__icon-wrap">
          <i class="${iconClass}"></i>
        </div>
        <div class="status-card__content">
          ${contentHtml}
        </div>
      </div>
    `;
    container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };

  const showToastNotification = (type, title, message = '') => {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: type,
        title: title,
        text: message,
        toast: true,
        position: 'top-end',
        timer: 3500,
        showConfirmButton: false,
      });
      return;
    }

    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-3 rounded-lg text-sm text-white shadow-lg ${type === 'success' ? 'bg-emerald-600' : type === 'warning' ? 'bg-amber-600' : 'bg-rose-600'}`;
    toast.textContent = title + (message ? `: ${message}` : '');
    document.body.appendChild(toast);
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 3500);
  };
  document.addEventListener('click', async (e) => {
    const formatBtn = e.target.closest('[data-format]');
    if (!formatBtn) return;
    e.preventDefault();

    const format = formatBtn.dataset.format;
    const textarea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selected = textarea.value.substring(start, end);
    const placeholder = formatBtn.dataset.placeholder || '';
    const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
    let replacement = '';

    if (format === 'bold') {
      replacement = `**${selected || placeholder}**`;
    } else if (format === 'italic') {
      replacement = `*${selected || placeholder}*`;
    } else if (format === 'code') {
      replacement = selected.includes('\n') ? `\`\`\`\n${selected}\n\`\`\`` : `\`${selected || placeholder}\``;
    } else if (format === 'link') {
      const linkPromptTitle = formatBtn.dataset.linkPromptTitle || '';
      const linkPromptPlaceholder = formatBtn.dataset.linkPromptPlaceholder || 'https://';
      const defaultText = selected || placeholder;
      let url = 'https://';
      if (typeof Swal !== 'undefined') {
        const result = await Swal.fire({
          title: linkPromptTitle,
          input: 'url',
          inputPlaceholder: linkPromptPlaceholder,
          showCancelButton: true,
          confirmButtonText: swalConfig.swalOk || swalConfig.swalConfirmYes || '',
          cancelButtonText: swalConfig.swalCancel || swalConfig.swalConfirmNo || '',
        });
        if (!result.isConfirmed || !result.value) return;
        url = result.value.trim();
      }
      replacement = `[${defaultText}](${url})`;
    } else if (format === 'quote') {
      if (selected) {
        replacement = selected.split('\n').map((line) => `> ${line}`).join('\n') + '\n';
      } else {
        replacement = `> ${placeholder}\n`;
      }
    }

    textarea.setRangeText(replacement, start, end, 'end');
    textarea.focus();
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  });

  const sanitizeHtml = (html) => {
    if (!html) return '';
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach((el) => el.remove());
    parsed.querySelectorAll('*').forEach((el) => {
      Array.from(el.attributes).forEach((attr) => {
        if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
          el.removeAttribute(attr.name);
        }
      });
    });
    return parsed.body.innerHTML;
  };

  const renderSimpleMarkdownFallback = (text) => {
    let out = text
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');

    out = out.replace(/```([\s\S]*?)```/g, '<pre><code>$1</code></pre>');
    out = out.replace(/`([^`]+)`/g, '<code>$1</code>');
    const dStarRegex = new RegExp('\\*\\*([^*]+)\\*\\*', 'g');
    out = out.replace(dStarRegex, '<strong>$1</strong>');
    const sStarRegex = new RegExp('\\*([^*]+)\\*', 'g');
    out = out.replace(sStarRegex, '<em>$1</em>');
    out = out.replace(/^> (.*)$/gm, '<blockquote>$1</blockquote>');
    out = out.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
    out = out.replace(/\n{2,}/g, '</p><p>');
    out = out.replace(/\n/g, '<br>');
    return `<p>${out}</p>`;
  };

  const setupCodeCopyButtons = () => {
    const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
    const copyCodeLabel = swalConfig.labelCopyCode || '';
    const codeCopiedLabel = swalConfig.labelCodeCopied || '';

    document.querySelectorAll('.postbit__message pre').forEach((pre) => {
      if (pre.querySelector('.code-copy-btn')) return;

      const copyBtn = document.createElement('button');
      copyBtn.type = 'button';
      copyBtn.className = 'code-copy-btn';
      copyBtn.setAttribute('aria-label', copyCodeLabel);
      copyBtn.setAttribute('title', copyCodeLabel);

      const copyIcon = document.createElement('i');
      copyIcon.className = 'fa-regular fa-copy';
      copyBtn.appendChild(copyIcon);

      copyBtn.addEventListener('click', async () => {
        const code = pre.querySelector('code')?.innerText || pre.innerText;
        try {
          await navigator.clipboard.writeText(code);
          const checkIcon = document.createElement('i');
          checkIcon.className = 'fa-solid fa-check text-emerald-400';
          copyBtn.replaceChildren(checkIcon);
          copyBtn.setAttribute('aria-label', codeCopiedLabel);
          setTimeout(() => {
            const resetIcon = document.createElement('i');
            resetIcon.className = 'fa-regular fa-copy';
            copyBtn.replaceChildren(resetIcon);
            copyBtn.setAttribute('aria-label', copyCodeLabel);
          }, 2000);
        } catch (copyErr) {}
      });

      pre.appendChild(copyBtn);
    });
  };

  let previewDebounceTimer = null;

  const renderReplyPreview = async (previewBox, text) => {
    if (!previewBox) return;
    const emptyText = previewBox.dataset.emptyText || '';
    const loadingText = previewBox.dataset.loadingText || '';
    const previewTitle = previewBox.dataset.previewTitle || '';
    const previewDesc = previewBox.dataset.previewDesc || '';
    const previewClose = previewBox.dataset.previewClose || '';

    if (!text) {
      previewBox.innerHTML = `
        <div class="reply-preview-card card p-0 rounded-2xl bg-surface-elevated border border-white/10 shadow-lg overflow-hidden transition-all">
          <div class="reply-preview-card__header flex items-center justify-between px-5 py-3 border-b border-white/10 bg-surface/50">
            <div class="flex items-center gap-2.5">
              <span class="reply-preview__live-dot reply-preview__live-dot--idle"></span>
              <i class="fa-solid fa-feather-pointed text-xs text-muted"></i>
              <span class="text-xs font-bold uppercase tracking-wider text-muted">${previewTitle}</span>
            </div>
            <button type="button" class="reply-preview__close-btn" data-action="toggle-reply-preview" title="${previewClose}" aria-label="${previewClose}">
              <i class="fa-solid fa-xmark text-sm"></i>
            </button>
          </div>
          <div class="p-6">
            <div class="card status-card status-card--neutral status-card--compact status-card--motion w-full border-0 bg-transparent p-0 shadow-none">
              <div class="status-card__icon-wrap" aria-hidden="true">
                <i class="fa-solid fa-pen-nib"></i>
              </div>
              <div class="status-card__content">
                <h4 class="status-card__title">${emptyText}</h4>
                <p class="status-card__message">${previewDesc || emptyText}</p>
              </div>
            </div>
          </div>
        </div>
      `;
      return;
    }

    const words = text.split(/\s+/).filter(Boolean).length;
    const chars = text.length;
    const statsText = `${words} kelime • ${chars} karakter`;

    previewBox.innerHTML = `
      <div class="reply-preview-card card p-0 rounded-2xl bg-surface-elevated border border-white/10 shadow-lg overflow-hidden transition-all">
        <div class="reply-preview-card__header flex items-center justify-between px-5 py-3 border-b border-white/10 bg-surface/50">
          <div class="flex items-center gap-2.5">
            <span class="reply-preview__live-dot reply-preview__live-dot--busy"></span>
            <i class="fa-solid fa-spinner fa-spin text-xs text-primary"></i>
            <span class="text-xs font-bold uppercase tracking-wider text-primary">${loadingText}</span>
          </div>
        </div>
        <div class="p-6">
          <div class="card status-card status-card--info status-card--compact status-card--motion w-full border-0 bg-transparent p-0 shadow-none">
            <div class="status-card__icon-wrap" aria-hidden="true">
              <i class="fa-solid fa-spinner fa-spin"></i>
            </div>
            <div class="status-card__content">
              <p class="status-card__message">${loadingText}</p>
            </div>
          </div>
        </div>
      </div>
    `;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let htmlContent = '';
    try {
      const previewEndpoint = window.__appConfig?.api?.markdownPreview || '';
      if (previewEndpoint) {
        const res = await fetch(previewEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ content: text }),
        });
        if (res.ok) {
          const data = await res.json();
          if (data && data.html) {
            htmlContent = data.html;
          }
        }
      }
    } catch (err) {}

    if (!htmlContent) {
      htmlContent = renderSimpleMarkdownFallback(text);
    }

    previewBox.innerHTML = `
      <div class="reply-preview-card card p-0 rounded-2xl bg-surface-elevated border border-white/10 shadow-lg overflow-hidden transition-all">
        <div class="reply-preview-card__header flex items-center justify-between px-5 py-3 border-b border-white/10 bg-surface/50">
          <div class="flex items-center gap-2.5">
            <span class="reply-preview__live-dot"></span>
            <i class="fa-solid fa-eye text-xs text-primary"></i>
            <span class="text-xs font-bold uppercase tracking-wider text-primary">${previewTitle}</span>
          </div>
          <div class="flex items-center gap-3 text-xs text-muted">
            <span class="reply-preview__stats">${statsText}</span>
            <button type="button" class="reply-preview__close-btn" data-action="toggle-reply-preview" title="${previewClose}" aria-label="${previewClose}">
              <i class="fa-solid fa-xmark text-sm"></i>
            </button>
          </div>
        </div>
        <div class="reply-preview-card__body p-5 postbit__message">
          ${sanitizeHtml(htmlContent)}
        </div>
      </div>
    `;

    setupCodeCopyButtons();
  };

  document.addEventListener('click', async (e) => {
    const previewBtn = e.target.closest('[data-action="toggle-reply-preview"]');
    if (!previewBtn) return;
    e.preventDefault();

    const previewBox = document.querySelector('#reply-preview-box');
    const textarea = document.querySelector('#thread-reply-textarea');
    const toggleBtns = document.querySelectorAll('[data-action="toggle-reply-preview"]');
    if (!previewBox || !textarea) return;

    const isHidden = previewBox.classList.contains('hidden') || previewBox.hidden;
    if (isHidden) {
      previewBox.classList.remove('hidden');
      previewBox.hidden = false;
      toggleBtns.forEach((btn) => btn.classList.add('btn--active'));
      await renderReplyPreview(previewBox, textarea.value.trim());
    } else {
      previewBox.classList.add('hidden');
      previewBox.hidden = true;
      toggleBtns.forEach((btn) => btn.classList.remove('btn--active'));
    }
  });

  const setupReplyEditor = () => {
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
    if (currentUserId === '0') {
      return;
    }
    const tenantMeta = document.querySelector('meta[name="tenant-id"]');
    const tenantId = tenantMeta ? (tenantMeta.getAttribute('content') || '0') : '0';
    const tenantPrefix = tenantId !== '0' && tenantId !== '' ? `t${tenantId}_` : '';
    const draftStorageKey = `forum_reply_draft_${tenantPrefix}u${currentUserId}_thread_${threadId}`;

    if (replyTextarea && !replyTextarea.dataset.draftBound) {
      replyTextarea.dataset.draftBound = 'true';
      const savedDraft = localStorage.getItem(draftStorageKey);
      if (savedDraft && !replyTextarea.value.trim()) {
        replyTextarea.value = savedDraft;
      }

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
            renderReplyPreview(previewBox, val.trim());
          }, 250);
        }
      });
    }

    const attachmentsInput = document.querySelector('#reply-attachments-input') || document.querySelector('#reply-attachments');
    const attachmentsNamesContainer = document.querySelector('#reply-attachments-names');
    if (attachmentsInput && attachmentsNamesContainer && !attachmentsInput.dataset.bound) {
      attachmentsInput.dataset.bound = 'true';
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

    if (replyForm && !replyForm.dataset.submitBound) {
      replyForm.dataset.submitBound = 'true';
      replyForm.addEventListener('submit', async (e) => {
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
          showStatusCard('warning', warningText);
          showToastNotification('warning', warningText);
          textarea.focus();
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
            } catch (jsonErr) {
              errorData = null;
            }

            const errorCode = errorData?.error?.code || '';
            const errorMsg = errorData?.error?.message || replyFailedMsg;

            replyForm.dataset.submitting = 'false';
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.innerHTML = originalBtnText;
            }

            if (errorCode === 'thread_locked') {
              showStatusCard('warning', threadLockedTitle, threadLockedMsg);
              if (typeof Swal !== 'undefined') {
                Swal.fire({
                  icon: 'warning',
                  title: threadLockedTitle,
                  text: threadLockedMsg,
                  confirmButtonText: threadLockedConfirm,
                });
              } else {
                showToastNotification('warning', threadLockedTitle, threadLockedShort);
              }
              return;
            }

            showStatusCard('danger', errorMsg);
            showToastNotification('error', errorMsg);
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

          showStatusCard('danger', replyErrorMsg);
          showToastNotification('error', replyErrorMsg);
        } catch (fetchErr) {
          replyForm.dataset.submitting = 'false';
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
          }

          showStatusCard('danger', connectionErrorMsg);
          showToastNotification('error', connectionErrorMsg);
        }
      });
    }
  };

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
        showToastNotification('success', successMsg);
      }
    } catch (err) {}
  });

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
          showToastNotification(res.ok ? 'success' : 'error', res.ok ? reportSuccess : reportFail);
        } catch (err) {}
      }
    }
  });

  const handlePostAnchor = () => {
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
  };

  if (typeof window !== 'undefined' && window.visualViewport) {
    window.visualViewport.addEventListener('resize', () => {
      const activeEl = document.activeElement;
      if (activeEl && (activeEl.id === 'thread-reply-textarea' || activeEl.tagName === 'TEXTAREA')) {
        activeEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }
    });
  }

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

  const setupPostbitTabs = () => {
    document.removeEventListener('click', handlePostbitTabClick);
    document.addEventListener('click', handlePostbitTabClick);
    document.removeEventListener('keydown', handlePostbitTabKeydown);
    document.addEventListener('keydown', handlePostbitTabKeydown);
  };

  window.initPostbit = () => {
    setupCodeCopyButtons();
    setupReplyEditor();
    handlePostAnchor();
    setupPostbitTabs();
    if (window.initUserHoverCard) {
      window.initUserHoverCard();
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      window.initPostbit();
    });
  } else {
    window.initPostbit();
  }

  document.addEventListener('submit', (e) => {
    const target = e.target;
    if (target && target instanceof HTMLFormElement && typeof target.action === 'string' && (/\/(logout|cikis|abmelden)\b/.test(target.action) || target.dataset.actionType === 'logout')) {
      const keysToRemove = [];
      for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (key && key.startsWith('forum_reply_draft_')) {
          keysToRemove.push(key);
        }
      }
      keysToRemove.forEach((k) => localStorage.removeItem(k));
    }
  });

  document.addEventListener('htmx:afterSwap', () => {
    window.initPostbit();
  });
})();
