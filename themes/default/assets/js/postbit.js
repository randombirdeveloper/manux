import './user-hover-card.js';
import './postbit-layout.js';
import './dm-chat-bridge.js';
import { initMentionAutocomplete } from './mention-autocomplete.js';
import './postbit-actions.js';
(() => {
  if (window.__postbitScriptLoaded) {
    if (window.initPostbit) {
      window.initPostbit();
    }
    return;
  }
  window.__postbitScriptLoaded = true;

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

  document.addEventListener('click', async (e) => {
    const previewBtn = e.target.closest('[data-action="toggle-reply-preview"]');
    if (!previewBtn) return;
    e.preventDefault();

    const previewBox = document.querySelector('#reply-preview-box');
    const textarea = document.querySelector('#thread-reply-textarea');
    if (!previewBox || !textarea) return;

    const isHidden = previewBox.classList.contains('hidden') || previewBox.hidden;
    if (isHidden) {
      previewBox.classList.remove('hidden');
      previewBox.hidden = false;
      previewBtn.classList.add('btn--active');
      const text = textarea.value.trim();
      const emptyText = previewBox.dataset.emptyText || '';
      const loadingText = previewBox.dataset.loadingText || '';

      if (!text) {
        previewBox.innerHTML = `<p class="text-muted italic text-slate-400">${emptyText}</p>`;
        return;
      }

      previewBox.innerHTML = `<div class="text-sm text-slate-400"><i class="fa-solid fa-spinner fa-spin"></i> ${loadingText}</div>`;

      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        const previewEndpoint = window.__appConfig?.api?.markdownPreview || '';
        if (!previewEndpoint) return;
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
            previewBox.innerHTML = sanitizeHtml(data.html);
            return;
          }
        }
        previewBox.innerHTML = sanitizeHtml(renderSimpleMarkdownFallback(text));
      } catch (apiErr) {
        previewBox.innerHTML = sanitizeHtml(renderSimpleMarkdownFallback(text));
      }
    } else {
      previewBox.classList.add('hidden');
      previewBox.hidden = true;
      previewBtn.classList.remove('btn--active');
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
        const val = replyTextarea.value;
        if (val.trim()) {
          localStorage.setItem(draftStorageKey, val);
        } else {
          localStorage.removeItem(draftStorageKey);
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
          showToastNotification('warning', emptyReplyMsg);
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

          showToastNotification('error', replyErrorMsg);
        } catch (fetchErr) {
          replyForm.dataset.submitting = 'false';
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
          }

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

  window.initPostbit = () => {
    setupCodeCopyButtons();
    setupReplyEditor();
    handlePostAnchor();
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
