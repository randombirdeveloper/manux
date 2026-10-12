import { PostbitMarkdownParser } from './PostbitMarkdownParser.js';

export class PostbitReplyPreview {
  static setupCodeCopyButtons() {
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
        } catch (_) {}
      });

      pre.appendChild(copyBtn);
    });
  }

  static async renderReplyPreview(previewBox, text) {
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
    const statsText = `${words} • ${chars}`;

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
      const replyForm = document.querySelector('#reply-form');
      const isGuestReply = Boolean(replyForm?.querySelector('[name="guest_nickname"]'));
      if (previewEndpoint && !isGuestReply) {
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
    } catch (_) {}

    if (!htmlContent) {
      htmlContent = PostbitMarkdownParser.renderSimpleMarkdownFallback(text);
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
          ${PostbitMarkdownParser.sanitizeHtml(htmlContent)}
        </div>
      </div>
    `;

    PostbitReplyPreview.setupCodeCopyButtons();
  }

  static initToggleListener() {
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
        await PostbitReplyPreview.renderReplyPreview(previewBox, textarea.value.trim());
      } else {
        previewBox.classList.add('hidden');
        previewBox.hidden = true;
        toggleBtns.forEach((btn) => btn.classList.remove('btn--active'));
      }
    });
  }
}
