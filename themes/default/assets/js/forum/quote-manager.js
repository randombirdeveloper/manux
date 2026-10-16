const STORAGE_KEY = 'manux_multiquote_queue';

export class QuoteManager {
  constructor(options = {}) {
    this.storageKey = options.storageKey || STORAGE_KEY;
    this.editorSelector = options.editorSelector || '#reply-content-textarea, textarea[name="content"], [data-reply-editor-input]';
    this.tooltip = null;
    this.activeSelectionData = null;
    this.init();
  }

  init() {
    this.createTooltip();
    this.onMouseUp = (e) => this.handleSelectionChange(e);
    this.onClick = (e) => this.handleDocumentClick(e);
    document.addEventListener('mouseup', this.onMouseUp);
    document.addEventListener('click', this.onClick);
    this.syncMultiQuoteUi();
  }

  destroy() {
    document.removeEventListener('mouseup', this.onMouseUp);
    document.removeEventListener('click', this.onClick);
    if (this.tooltip && this.tooltip.parentNode) {
      this.tooltip.parentNode.removeChild(this.tooltip);
    }
    this.tooltip = null;
  }

  createTooltip() {
    const existing = document.getElementById('selection-quote-tooltip');
    if (existing) {
      this.tooltip = existing;
      return;
    }
    const el = document.createElement('div');
    el.id = 'selection-quote-tooltip';
    el.className = 'selection-quote-tooltip hidden fixed z-50 flex items-center gap-1 p-1.5 rounded-lg bg-dark-surface border border-dark-border shadow-xl';
    el.innerHTML = `
      <button type="button" class="btn btn--xs btn--primary" data-quote-action="quote-now">
        <i class="fa-solid fa-quote-right mr-1"></i><span>Alıntıla</span>
      </button>
      <button type="button" class="btn btn--xs btn--secondary" data-quote-action="multiquote-add">
        <i class="fa-solid fa-plus mr-1"></i><span>+Çoklu Alıntı</span>
      </button>
    `;
    document.body.appendChild(el);
    this.tooltip = el;
  }

  handleSelectionChange(e) {
    if (this.tooltip && this.tooltip.contains(e?.target)) {
      return;
    }
    const selection = window.getSelection ? window.getSelection() : null;
    const selectedText = selection ? String(selection.toString()).trim() : '';
    if (!selectedText) {
      this.hideTooltip();
      return;
    }

    const anchorNode = selection.anchorNode;
    const anchorEl = anchorNode?.nodeType === 1 ? anchorNode : anchorNode?.parentElement;
    const postContainer = anchorEl?.closest('[data-post-id], .post-card, .forum-post');
    if (!postContainer) {
      this.hideTooltip();
      return;
    }

    const postId = String(postContainer.dataset.postId || postContainer.id?.replace(/^post-/, '') || '');
    const author = String(
      postContainer.dataset.postAuthor
        || postContainer.querySelector('[data-post-author], .post-author__name, .author-name')?.textContent
        || 'Üye'
    ).trim();

    this.activeSelectionData = {
      postId,
      author,
      text: selectedText,
    };

    let rect = { top: 100, left: 100, width: 80 };
    if (selection.rangeCount > 0) {
      const rangeRect = selection.getRangeAt(0).getBoundingClientRect();
      if (rangeRect && (rangeRect.top || rangeRect.left)) {
        rect = rangeRect;
      }
    }

    if (this.tooltip) {
      this.tooltip.style.top = `${Math.max(8, rect.top - 42)}px`;
      this.tooltip.style.left = `${Math.max(8, rect.left + rect.width / 2 - 70)}px`;
      this.tooltip.classList.remove('hidden');
    }
  }

  hideTooltip() {
    if (this.tooltip) {
      this.tooltip.classList.add('hidden');
    }
    this.activeSelectionData = null;
  }

  handleDocumentClick(e) {
    const actionBtn = e.target.closest('[data-quote-action]');
    if (actionBtn && this.activeSelectionData) {
      e.preventDefault();
      const action = actionBtn.dataset.quoteAction;
      if (action === 'quote-now') {
        this.insertQuoteIntoEditor(this.activeSelectionData);
      } else if (action === 'multiquote-add') {
        this.addToQueue(this.activeSelectionData);
      }
      if (window.getSelection) {
        window.getSelection().removeAllRanges();
      }
      this.hideTooltip();
      return;
    }

    const toggleBtn = e.target.closest('[data-multiquote-toggle]');
    if (toggleBtn) {
      e.preventDefault();
      const postEl = toggleBtn.closest('[data-post-id], .post-card, .forum-post');
      const postId = String(toggleBtn.dataset.postId || postEl?.dataset?.postId || '');
      const author = String(toggleBtn.dataset.postAuthor || postEl?.dataset?.postAuthor || 'Üye').trim();
      const text = String(
        toggleBtn.dataset.postExcerpt
          || postEl?.querySelector('.post-card__body, .post-content, [data-post-content]')?.textContent
          || ''
      ).trim();
      this.togglePostInQueue({ postId, author, text });
      return;
    }

    const insertAllBtn = e.target.closest('[data-insert-multiquotes]');
    if (insertAllBtn) {
      e.preventDefault();
      this.insertAllQueuedQuotes();
    }
  }

  formatQuoteBlock({ postId, author, text }) {
    const safeAuthor = String(author || 'Üye').replace(/["[\]]/g, '');
    const meta = postId ? `${safeAuthor}, post: ${postId}` : safeAuthor;
    return `[quote="${meta}"]\n${String(text || '').trim()}\n[/quote]\n\n`;
  }

  insertQuoteIntoEditor(quoteItem) {
    const editor = document.querySelector(this.editorSelector);
    const formatted = this.formatQuoteBlock(quoteItem);
    if (!editor) return formatted;

    const current = String(editor.value || '');
    const prefix = current.length > 0 && !current.endsWith('\n') ? '\n\n' : '';
    editor.value = current + prefix + formatted;
    editor.dispatchEvent(new Event('input', { bubbles: true }));
    if (typeof editor.focus === 'function') {
      editor.focus();
    }
    return formatted;
  }

  getQueue() {
    try {
      const raw = localStorage.getItem(this.storageKey);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch {
      return [];
    }
  }

  saveQueue(queue) {
    try {
      localStorage.setItem(this.storageKey, JSON.stringify(queue));
    } catch {
      return;
    }
    this.syncMultiQuoteUi();
  }

  addToQueue(quoteItem) {
    const queue = this.getQueue();
    queue.push({
      id: `mq_${Date.now()}_${Math.floor(Math.random() * 1000)}`,
      postId: String(quoteItem.postId || ''),
      author: String(quoteItem.author || 'Üye'),
      text: String(quoteItem.text || '').trim(),
    });
    this.saveQueue(queue);
    return queue;
  }

  togglePostInQueue(quoteItem) {
    const queue = this.getQueue();
    const existingIdx = queue.findIndex((q) => q.postId === String(quoteItem.postId) && q.text === String(quoteItem.text).trim());
    if (existingIdx !== -1) {
      queue.splice(existingIdx, 1);
      this.saveQueue(queue);
      return false;
    }
    this.addToQueue(quoteItem);
    return true;
  }

  reorderQueue(fromIndex, toIndex) {
    const queue = this.getQueue();
    if (fromIndex < 0 || fromIndex >= queue.length || toIndex < 0 || toIndex >= queue.length) {
      return queue;
    }
    const [moved] = queue.splice(fromIndex, 1);
    queue.splice(toIndex, 0, moved);
    this.saveQueue(queue);
    return queue;
  }

  removeFromQueue(index) {
    const queue = this.getQueue();
    if (index >= 0 && index < queue.length) {
      queue.splice(index, 1);
      this.saveQueue(queue);
    }
    return queue;
  }

  insertAllQueuedQuotes() {
    const queue = this.getQueue();
    if (queue.length === 0) return '';
    let combined = '';
    for (const item of queue) {
      combined += this.formatQuoteBlock(item);
    }
    const editor = document.querySelector(this.editorSelector);
    if (editor) {
      const current = String(editor.value || '');
      const prefix = current.length > 0 && !current.endsWith('\n') ? '\n\n' : '';
      editor.value = current + prefix + combined;
      editor.dispatchEvent(new Event('input', { bubbles: true }));
      if (typeof editor.focus === 'function') {
        editor.focus();
      }
    }
    this.saveQueue([]);
    return combined;
  }

  syncMultiQuoteUi() {
    const queue = this.getQueue();
    document.querySelectorAll('[data-insert-multiquotes]').forEach((btn) => {
      btn.classList.toggle('hidden', queue.length === 0);
      const countEl = btn.querySelector('[data-multiquote-count]');
      if (countEl) {
        countEl.textContent = String(queue.length);
      } else {
        btn.textContent = `Alıntıları Ekle (${queue.length})`;
      }
    });

    const postIds = new Set(queue.map((q) => String(q.postId)));
    document.querySelectorAll('[data-multiquote-toggle]').forEach((btn) => {
      const pid = String(btn.dataset.postId || btn.closest('[data-post-id]')?.dataset?.postId || '');
      btn.classList.toggle('is-active', Boolean(pid && postIds.has(pid)));
    });
  }
}
