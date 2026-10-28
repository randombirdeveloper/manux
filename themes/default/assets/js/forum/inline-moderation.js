const STORAGE_KEY = 'manux_inline_mod_selection';

export class InlineModerationBar {
  constructor(options = {}) {
    this.storageKey = options.storageKey || STORAGE_KEY;
    this.endpoint = options.endpoint || (typeof document !== 'undefined' && document.querySelector('[data-inline-mod-endpoint]')?.dataset.inlineModEndpoint) || '';
    this.onExecute = typeof options.onExecute === 'function' ? options.onExecute : null;
    this.bar = null;
    this.init();
  }

  init() {
    this.createBar();
    this.onChange = (e) => this.handleCheckboxChange(e);
    this.onClick = (e) => this.handleBarClick(e);
    document.addEventListener('change', this.onChange);
    document.addEventListener('click', this.onClick);
    this.syncCheckboxesAndBar();
  }

  destroy() {
    document.removeEventListener('change', this.onChange);
    document.removeEventListener('click', this.onClick);
    if (this.bar && this.bar.parentNode) {
      this.bar.parentNode.removeChild(this.bar);
    }
    this.bar = null;
  }

  createBar() {
    const existing = document.getElementById('inline-moderation-bar');
    if (existing) {
      this.bar = existing;
      return;
    }
    const el = document.createElement('div');
    el.id = 'inline-moderation-bar';
    el.className = 'inline-moderation-bar hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-50 flex items-center gap-3 px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border shadow-2xl';
    el.innerHTML = `
      <span class="badge badge--primary"><span data-inline-mod-count>0</span> Seçildi</span>
      <select class="input input--sm" data-inline-mod-action-select aria-label="Moderasyon İşlemi">
        <option value="lock">Kilitle</option>
        <option value="unlock">Kilidi Aç</option>
        <option value="pin">Sabitle</option>
        <option value="unpin">Sabitlemeyi Kaldır</option>
        <option value="merge">Konuları Birleştir (Merge)</option>
        <option value="move">Kategoriye Taşı</option>
        <option value="split_posts">Mesajları Yeni Konuya Böl (Split)</option>
        <option value="move_posts">Mesajları Başka Konuya Taşı</option>
        <option value="soft_delete">Sil (Soft Delete)</option>
        <option value="restore">Geri Yükle</option>
      </select>
      <button type="button" class="btn btn--sm btn--primary" data-inline-mod-execute>Uygula</button>
      <button type="button" class="btn btn--sm btn--ghost" data-inline-mod-clear>Temizle</button>
    `;
    document.body.appendChild(el);
    this.bar = el;
  }

  getState() {
    try {
      const raw = sessionStorage.getItem(this.storageKey);
      const parsed = raw ? JSON.parse(raw) : null;
      return {
        threads: Array.isArray(parsed?.threads) ? parsed.threads.map(Number).filter(Boolean) : [],
        posts: Array.isArray(parsed?.posts) ? parsed.posts.map(Number).filter(Boolean) : [],
      };
    } catch {
      return { threads: [], posts: [] };
    }
  }

  saveState(state) {
    try {
      sessionStorage.setItem(this.storageKey, JSON.stringify({
        threads: Array.from(new Set(state.threads || [])),
        posts: Array.from(new Set(state.posts || [])),
      }));
    } catch {
      return;
    }
    this.syncCheckboxesAndBar();
  }

  toggleItem(type, id, forceChecked = null) {
    const numId = Number(id);
    if (!numId) return;
    const state = this.getState();
    const bucket = type === 'post' ? 'posts' : 'threads';
    const idx = state[bucket].indexOf(numId);
    const shouldAdd = forceChecked !== null ? Boolean(forceChecked) : idx === -1;

    if (shouldAdd && idx === -1) {
      state[bucket].push(numId);
    } else if (!shouldAdd && idx !== -1) {
      state[bucket].splice(idx, 1);
    }
    this.saveState(state);
  }

  clearSelection() {
    this.saveState({ threads: [], posts: [] });
  }

  handleCheckboxChange(e) {
    const selectAll = e.target.closest('[data-inline-mod-select-all]');
    if (selectAll) {
      const targetType = selectAll.dataset.inlineModSelectAll || 'thread';
      const checked = Boolean(selectAll.checked);
      const state = this.getState();
      const bucket = targetType === 'post' ? 'posts' : 'threads';
      document.querySelectorAll(`[data-inline-mod-checkbox][data-mod-type="${targetType}"]`).forEach((cb) => {
        const id = Number(cb.dataset.modId || cb.value);
        if (!id) return;
        cb.checked = checked;
        if (checked && !state[bucket].includes(id)) {
          state[bucket].push(id);
        } else if (!checked) {
          state[bucket] = state[bucket].filter((item) => item !== id);
        }
      });
      this.saveState(state);
      return;
    }

    const cb = e.target.closest('[data-inline-mod-checkbox]');
    if (!cb) return;
    const type = cb.dataset.modType || 'thread';
    const id = Number(cb.dataset.modId || cb.value);
    this.toggleItem(type, id, cb.checked);
  }

  async handleBarClick(e) {
    const clearBtn = e.target.closest('[data-inline-mod-clear]');
    if (clearBtn) {
      e.preventDefault();
      this.clearSelection();
      return;
    }

    const execBtn = e.target.closest('[data-inline-mod-execute]');
    if (execBtn) {
      e.preventDefault();
      const selectEl = this.bar?.querySelector('[data-inline-mod-action-select]');
      const action = selectEl ? selectEl.value : 'lock';
      await this.executeAction(action);
    }
  }

  async executeAction(action, extraPayload = {}) {
    const state = this.getState();
    const total = state.threads.length + state.posts.length;
    if (total === 0) return null;

    const payload = {
      action,
      thread_ids: state.threads,
      post_ids: state.posts,
      ...extraPayload,
    };

    if (this.onExecute) {
      const res = await this.onExecute(payload);
      this.clearSelection();
      return res;
    }

    if (typeof fetch === 'function') {
      const csrfToken = typeof document !== 'undefined'
        ? (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
        : '';
      const response = await fetch(this.endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
      });
      this.clearSelection();
      return response;
    }

    this.clearSelection();
    return payload;
  }

  syncCheckboxesAndBar() {
    const state = this.getState();
    const totalCount = state.threads.length + state.posts.length;

    document.querySelectorAll('[data-inline-mod-checkbox]').forEach((cb) => {
      const type = cb.dataset.modType || 'thread';
      const id = Number(cb.dataset.modId || cb.value);
      const bucket = type === 'post' ? state.posts : state.threads;
      cb.checked = bucket.includes(id);
      const row = cb.closest('[data-thread-id], [data-post-id], .thread-row, .post-card');
      if (row) {
        row.classList.toggle('is-inline-mod-selected', cb.checked);
      }
    });

    if (this.bar) {
      this.bar.classList.toggle('hidden', totalCount === 0);
      const countEl = this.bar.querySelector('[data-inline-mod-count]');
      if (countEl) {
        countEl.textContent = String(totalCount);
      }
    }
  }
}
