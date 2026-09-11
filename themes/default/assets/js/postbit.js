import './user-hover-card.js';
import './postbit-layout.js';
import './dm-chat-bridge.js';

(() => {
  if (window.__postbitScriptLoaded) {
    if (window.initPostbit) {
      window.initPostbit();
    }
    return;
  }
  window.__postbitScriptLoaded = true;

  const activeControllers = new Map();

  const syncPostReactions = (postId, reactionsList) => {
    const postContainer = document.querySelector(`#post-${postId}`) || document.querySelector(`[data-post-id="${postId}"]`);
    if (!postContainer || !Array.isArray(reactionsList)) return;

    const reactionMap = new Map();
    reactionsList.forEach((r) => {
      reactionMap.set(r.type, {
        count: parseInt(r.count || 0, 10),
        active: Boolean(r.reacted_by_me),
      });
    });

    const buttons = postContainer.querySelectorAll('.reaction-btn');
    buttons.forEach((btn) => {
      const type = btn.dataset.reactionType;
      const state = reactionMap.get(type) || { count: 0, active: false };
      btn.dataset.active = state.active ? 'true' : 'false';
      btn.classList.toggle('reaction-btn--active', state.active);
      const countSpan = btn.querySelector('.count');
      if (countSpan) {
        countSpan.textContent = state.count > 0 ? String(state.count) : '';
      }
    });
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
    const btn = e.target.closest('.reaction-btn');
    if (!btn) return;
    e.preventDefault();

    const endpoint = btn.dataset.endpoint;
    const postId = btn.dataset.postId;
    const csrf = btn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (!endpoint || !postId) return;

    const requestKey = `${postId}-${btn.dataset.reactionType}`;
    if (activeControllers.has(requestKey)) {
      activeControllers.get(requestKey).abort();
    }
    const controller = new AbortController();
    activeControllers.set(requestKey, controller);

    const wasActive = btn.dataset.active === 'true';
    const countSpan = btn.querySelector('.count');
    const prevCount = parseInt(countSpan?.textContent || '0', 10);
    const newCount = wasActive ? Math.max(0, prevCount - 1) : prevCount + 1;

    btn.dataset.active = wasActive ? 'false' : 'true';
    btn.classList.toggle('reaction-btn--active', !wasActive);
    if (countSpan) {
      countSpan.textContent = newCount > 0 ? String(newCount) : '';
    }

    const method = wasActive ? 'DELETE' : 'PUT';

    try {
      const res = await fetch(endpoint, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
        signal: controller.signal,
      });

      if (res.ok) {
        let summary = null;
        if (res.status === 200) {
          const data = await res.json();
          summary = data?.data?.summary || data?.summary;
        }

        if (!summary) {
          const summaryRes = await fetch(`/api/v1/posts/${postId}/reactions`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
          });
          if (summaryRes.ok) {
            const summaryData = await summaryRes.json();
            summary = summaryData?.data?.summary || summaryData?.summary;
          }
        }

        if (summary && Array.isArray(summary.reactions)) {
          syncPostReactions(postId, summary.reactions);
        }
      } else {
        btn.dataset.active = wasActive ? 'true' : 'false';
        btn.classList.toggle('reaction-btn--active', wasActive);
        if (countSpan) {
          countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
        }

        const lang = document.querySelector('[data-swal-config]')?.dataset || {};
        let msg = lang.swalError || 'Bir hata oluştu.';

        if (res.status === 401) {
          msg = lang.swalUnauthorized || lang.swalInfo || 'Giriş yapmanız gerekiyor.';
        } else if (res.status === 403) {
          msg = lang.swalForbidden || lang.swalInfo || 'Bu işlem için yetkiniz yok.';
        } else if (res.status === 429) {
          msg = lang.swalRateLimit || lang.swalError || 'Çok fazla istek gönderildi.';
        } else if (res.status === 422) {
          try {
            const errData = await res.json();
            msg = errData?.error?.message || errData?.message || msg;
          } catch (jsonErr) {}
        }

        showToastNotification((res.status === 401 || res.status === 403) ? 'warning' : 'error', msg);
      }
    } catch (err) {
      if (err.name === 'AbortError') {
        return;
      }

      btn.dataset.active = wasActive ? 'true' : 'false';
      btn.classList.toggle('reaction-btn--active', wasActive);
      if (countSpan) {
        countSpan.textContent = prevCount > 0 ? String(prevCount) : '';
      }

      const lang = document.querySelector('[data-swal-config]')?.dataset || {};
      showToastNotification('error', lang.swalError || 'İşlem başarısız oldu.');
    } finally {
      if (activeControllers.get(requestKey) === controller) {
        activeControllers.delete(requestKey);
      }
    }
  });

  document.addEventListener('click', (e) => {
    const quoteBtn = e.target.closest('[data-action="quote"]');
    if (!quoteBtn) return;
    e.preventDefault();

    const author = quoteBtn.dataset.author || '';
    const text = quoteBtn.dataset.content || '';
    const replyArea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
    if (replyArea) {
      const quoteText = `> **${author}:**\n> ${text.split('\n').join('\n> ')}\n\n`;
      const current = replyArea.value;
      replyArea.value = current ? `${current}\n${quoteText}` : quoteText;
      replyArea.focus();
      const editorCard = document.querySelector('#reply-editor');
      if (editorCard) {
        editorCard.scrollIntoView({ behavior: 'smooth' });
      } else {
        replyArea.scrollIntoView({ behavior: 'smooth' });
      }
      replyArea.dispatchEvent(new Event('input', { bubbles: true }));
    }
  });

  document.addEventListener('click', (e) => {
    const formatBtn = e.target.closest('[data-format]');
    if (!formatBtn) return;
    e.preventDefault();

    const format = formatBtn.dataset.format;
    const textarea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selected = textarea.value.substring(start, end);
    let replacement = '';

    switch (format) {
      case 'bold':
        replacement = `**${selected || 'kalın metin'}**`;
        break;
      case 'italic':
        replacement = `*${selected || 'italik metin'}*`;
        break;
      case 'code':
        replacement = selected.includes('\n') ? `\`\`\`\n${selected}\n\`\`\`` : `\`${selected || 'kod'}\``;
        break;
      case 'link':
        replacement = `[${selected || 'bağlantı metni'}](https://)`;
        break;
      case 'quote':
        replacement = `> ${selected || 'alıntı metni'}\n`;
        break;
    }

    textarea.setRangeText(replacement, start, end, 'end');
    textarea.focus();
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  });

  document.addEventListener('click', async (e) => {
    const shareBtn = e.target.closest('[data-action="share"]');
    if (!shareBtn) return;
    e.preventDefault();

    const url = shareBtn.dataset.url || window.location.href;
    const title = document.title || 'Forum';
    const copiedMsg = shareBtn.dataset.copiedMsg || 'Bağlantı panoya kopyalandı!';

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
      showToastNotification('success', copiedMsg);
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Paylaş',
          text: 'Bağlantıyı kopyalayabilirsiniz:',
          input: 'text',
          inputValue: url,
          confirmButtonText: 'Kapat',
          inputAttributes: {
            readonly: 'readonly',
            autofocus: 'autofocus',
          },
        });
      } else {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4';
        const inner = document.createElement('div');
        inner.className = 'bg-white dark:bg-slate-800 p-4 rounded-xl max-w-md w-full shadow-xl';
        const label = document.createElement('p');
        label.className = 'text-sm font-semibold mb-2';
        label.textContent = 'Bağlantıyı kopyalayabilirsiniz:';
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'w-full p-2 border rounded text-sm mb-3';
        input.value = url;
        input.readOnly = true;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn btn--primary btn--sm';
        closeBtn.textContent = 'Kapat';
        closeBtn.addEventListener('click', () => modal.remove());
        inner.appendChild(label);
        inner.appendChild(input);
        inner.appendChild(closeBtn);
        modal.appendChild(inner);
        document.body.appendChild(modal);
        input.select();
      }
    }
  });

  document.addEventListener('click', (e) => {
    const toggleBtn = e.target.closest('[data-action="toggle-signature"]');
    if (!toggleBtn) return;
    e.preventDefault();

    const targetSelector = toggleBtn.dataset.target;
    if (!targetSelector) return;
    const sigElement = document.querySelector(targetSelector);
    if (!sigElement) return;

    const isExpanded = sigElement.classList.toggle('is-expanded');
    const expandLabel = toggleBtn.dataset.expandLabel || 'İmzayı Genişlet';
    const collapseLabel = toggleBtn.dataset.collapseLabel || 'İmzayı Daralt';

    toggleBtn.textContent = isExpanded ? collapseLabel : expandLabel;
    toggleBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
  });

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

      if (!text) {
        previewBox.innerHTML = '<p class="text-muted italic text-slate-400">Önizlenecek metin henüz yazılmadı...</p>';
        return;
      }

      previewBox.innerHTML = '<div class="text-sm text-slate-400"><i class="fa-solid fa-spinner fa-spin"></i> Önizleme yükleniyor...</div>';

      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        const res = await fetch('/api/v1/markdown/preview', {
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
            previewBox.innerHTML = data.html;
            return;
          }
        }
        previewBox.innerHTML = renderSimpleMarkdownFallback(text);
      } catch (apiErr) {
        previewBox.innerHTML = renderSimpleMarkdownFallback(text);
      }
    } else {
      previewBox.classList.add('hidden');
      previewBox.hidden = true;
      previewBtn.classList.remove('btn--active');
    }
  });

  const setupReplyEditor = () => {
    const replyTextarea = document.querySelector('#thread-reply-textarea');
    const replyForm = document.querySelector('#reply-form');
    const threadIdMatch = window.location.pathname.match(/\/threads\/(\d+)/);
    const threadId = threadIdMatch ? threadIdMatch[1] : 'current';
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

    const attachmentsInput = document.querySelector('#reply-attachments');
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
      if (textarea && !textarea.value.trim()) {
        e.preventDefault();
        showToastNotification('warning', 'Lütfen bir yanıt metni girin.');
        textarea.focus();
        return;
      }

      e.preventDefault();
      replyForm.dataset.submitting = 'true';

      let originalBtnText = '';
      if (submitBtn) {
        submitBtn.disabled = true;
        originalBtnText = submitBtn.innerHTML;
        const submittingLabel = submitBtn.dataset.submittingLabel || 'Gönderiliyor...';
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
          const errorMsg = errorData?.error?.message || 'Yanıt gönderilemedi.';

          replyForm.dataset.submitting = 'false';
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
          }

          if (errorCode === 'thread_locked') {
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'warning',
                title: 'Konu Kilitlendi',
                text: 'Siz yanıtınızı yazarken bu konu kilitlendi. Yazdığınız metin korundu; panoya kopyalayabilirsiniz.',
                confirmButtonText: 'Anladım',
              });
            } else {
              showToastNotification('warning', 'Konu Kilitlendi', 'Siz yazarken konu kilitlendi. Metniniz korundu.');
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

        showToastNotification('error', 'Yanıt gönderilirken bir hata oluştu.');
      } catch (fetchErr) {
        replyForm.dataset.submitting = 'false';
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnText;
        }

        showToastNotification('error', 'Bağlantı hatası oluştu. Yazdığınız metin korundu.');
      }
    });
  }
  };

  document.addEventListener('click', async (e) => {
    const delBtn = e.target.closest('[data-action="delete-post"]');
    if (!delBtn) return;
    e.preventDefault();

    const postId = delBtn.dataset.postId;
    const confirmMsg = delBtn.dataset.confirm || 'Bu mesajı silmek istediğinize emin misiniz?';
    if (!postId) return;

    if (typeof Swal !== 'undefined') {
      const result = await Swal.fire({
        title: confirmMsg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sil',
        cancelButtonText: 'İptal',
        confirmButtonColor: '#e11d48',
      });
      if (!result.isConfirmed) return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    try {
      const res = await fetch(`/api/v1/posts/${postId}`, {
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
        showToastNotification('success', 'Mesaj silindi.');
      }
    } catch (err) {}
  });

  document.addEventListener('click', async (e) => {
    const reportBtn = e.target.closest('[data-report-post]');
    if (!reportBtn) return;
    e.preventDefault();

    const postId = reportBtn.dataset.postId || reportBtn.dataset.reportPost;
    if (!postId) return;

    if (typeof Swal !== 'undefined') {
      const { value: reason } = await Swal.fire({
        title: 'İçeriği Raporla',
        input: 'textarea',
        inputPlaceholder: 'Raporlama gerekçenizi yazın...',
        showCancelButton: true,
        confirmButtonText: 'Gönder',
        cancelButtonText: 'İptal',
        inputValidator: (value) => {
          if (!value || !value.trim()) {
            return 'Lütfen bir gerekçe belirtin.';
          }
        }
      });

      if (reason) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
          const res = await fetch('/api/v1/reports', {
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
          showToastNotification(res.ok ? 'success' : 'error', res.ok ? 'Raporunuz iletildi.' : 'İşlem başarısız oldu.');
        } catch (err) {}
      }
    }
  });

  const setupCodeCopyButtons = () => {
    document.querySelectorAll('.postbit__message pre').forEach((pre) => {
      if (pre.querySelector('.code-copy-btn')) return;

      const copyBtn = document.createElement('button');
      copyBtn.type = 'button';
      copyBtn.className = 'code-copy-btn';
      copyBtn.setAttribute('aria-label', 'Kodu Kopyala');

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
          setTimeout(() => {
            const resetIcon = document.createElement('i');
            resetIcon.className = 'fa-regular fa-copy';
            copyBtn.replaceChildren(resetIcon);
          }, 2000);
        } catch (copyErr) {}
      });

      pre.appendChild(copyBtn);
    });
  };

  window.initPostbit = () => {
    setupCodeCopyButtons();
    setupReplyEditor();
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
    if (target && target instanceof HTMLFormElement && typeof target.action === 'string' && target.action.includes('/logout')) {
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
