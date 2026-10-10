export class DraftManager {
  constructor(editorInstance) {
    this.instance = editorInstance;
    this.container = editorInstance.container;
    this.storageKey = this.resolveStorageKey();
    this.saveTimeout = null;
    this.saveIntervalMs = 5000;
    this.maxAgeMs = 7 * 24 * 60 * 60 * 1000;

    this.cleanupOldDrafts();
    this.bindEvents();
  }

  resolveStorageKey() {
    if (this.container && this.container.dataset.draftKey) {
      return `draft:${this.container.dataset.draftKey}`;
    }
    const form = this.container ? this.container.closest('form') : null;
    if (form && form.id) {
      return `draft:form:${form.id}`;
    }
    const id = this.container ? this.container.id || 'default' : 'default';
    return `draft:editor:${id}`;
  }

  getStorage() {
    try {
      if (typeof localStorage !== 'undefined') {
        return localStorage;
      }
      if (typeof sessionStorage !== 'undefined') {
        return sessionStorage;
      }
    } catch (_) {
      return null;
    }
    return null;
  }

  bindEvents() {
    if (typeof window !== 'undefined') {
      window.addEventListener('beforeunload', () => {
        this.saveNow();
      });
    }

    const form = this.container ? this.container.closest('form') : null;
    if (form) {
      form.addEventListener('submit', () => {
        this.clearDraft();
      });
    }
  }

  scheduleSave() {
    if (this.saveTimeout) {
      clearTimeout(this.saveTimeout);
    }
    this.saveTimeout = setTimeout(() => {
      this.saveNow();
    }, this.saveIntervalMs);
  }

  saveNow() {
    const storage = this.getStorage();
    if (!storage || !this.storageKey) return;

    const content = this.instance.getValue();
    if (!content || !content.trim()) {
      return;
    }

    const titleInput = document.querySelector('[data-thread-title], input[name="title"]');
    const title = titleInput ? titleInput.value : '';

    const payload = {
      content,
      content_format: 'markdown',
      timestamp: Date.now(),
      title,
    };

    try {
      storage.setItem(this.storageKey, JSON.stringify(payload));
    } catch (_) {
    }
  }

  getSavedDraft() {
    const storage = this.getStorage();
    if (!storage || !this.storageKey) return null;

    try {
      const raw = storage.getItem(this.storageKey);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === 'object' && parsed.content) {
        if (Date.now() - (parsed.timestamp || 0) > this.maxAgeMs) {
          storage.removeItem(this.storageKey);
          return null;
        }
        return parsed;
      }
    } catch (_) {
      return null;
    }
    return null;
  }

  async checkAndRestoreDraft() {
    const draft = this.getSavedDraft();
    if (!draft || !draft.content || !draft.content.trim()) {
      return false;
    }

    const currentContent = this.instance.getValue();
    if (currentContent && currentContent.trim() === draft.content.trim()) {
      return false;
    }

    const labels = this.instance.labels || {};
    const confirmTitle = labels.draft_confirm_title || 'Unsaved Draft Found';
    const confirmText = labels.draft_found || 'You have an unsaved draft. Would you like to restore it?';
    const confirmYes = labels.draft_confirm_yes || 'Restore';
    const confirmNo = labels.draft_confirm_no || 'Discard';

    if (typeof Swal !== 'undefined') {
      const result = await Swal.fire({
        title: confirmTitle,
        text: confirmText,
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: confirmYes,
        cancelButtonText: confirmNo,
        backdrop: true,
      });

      if (result.isConfirmed) {
        this.restoreDraft(draft);
        return true;
      }
      this.clearDraft();
      return false;
    }

    this.restoreDraft(draft);
    return true;
  }

  restoreDraft(draft) {
    if (!draft || !draft.content) return;
    this.instance.setValue(draft.content);

    if (draft.title) {
      const titleInput = document.querySelector('[data-thread-title], input[name="title"]');
      if (titleInput && !titleInput.value) {
        titleInput.value = draft.title;
        titleInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }

    const labels = this.instance.labels || {};
    if (typeof Swal !== 'undefined' && labels.draft_restored) {
      Swal.fire({
        title: labels.draft_restored,
        icon: 'success',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
      });
    }
  }

  clearDraft() {
    const storage = this.getStorage();
    if (storage && this.storageKey) {
      try {
        storage.removeItem(this.storageKey);
      } catch (_) {
      }
    }
  }

  cleanupOldDrafts() {
    const storage = this.getStorage();
    if (!storage) return;

    try {
      const keys = [];
      if (typeof storage.length === 'number') {
        for (let i = 0; i < storage.length; i++) {
          const k = storage.key(i);
          if (k) keys.push(k);
        }
      }
      const now = Date.now();
      for (const key of keys) {
        if (key.startsWith('draft:')) {
          const raw = storage.getItem(key);
          if (raw) {
            try {
              const parsed = JSON.parse(raw);
              if (parsed && parsed.timestamp && now - parsed.timestamp > this.maxAgeMs) {
                storage.removeItem(key);
              }
            } catch (_) {
              storage.removeItem(key);
            }
          }
        }
      }
    } catch (_) {
    }
  }
}
