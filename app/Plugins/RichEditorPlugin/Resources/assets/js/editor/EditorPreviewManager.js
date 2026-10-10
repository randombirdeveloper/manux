export class EditorPreviewManager {
  constructor(instance) {
    this.instance = instance;
    this.previewAbortController = null;
    this.previewDebounceTimer = null;
  }

  get previewSurface() {
    return this.instance.previewSurface;
  }

  get previewUrl() {
    return this.instance.previewUrl;
  }

  get labels() {
    return this.instance.labels;
  }

  refreshPreview(immediate = false) {
    if (!this.previewSurface) return;

    if (this.previewAbortController) {
      this.previewAbortController.abort();
    }
    clearTimeout(this.previewDebounceTimer);

    const content = this.instance.getValue();
    if (!content.trim()) {
      const doc = new DOMParser().parseFromString(
        '<div class="rich-editor-preview-placeholder"><i class="fa-solid fa-eye-slash"></i><span>' + this.labels.preview_empty + '</span></div>',
        'text/html'
      );
      this.previewSurface.replaceChildren(...doc.body.childNodes);
      this.instance.setSyncStatus('ready');
      return;
    }

    const runFetch = () => {
      this.previewAbortController = new AbortController();
      this.instance.setSyncStatus('syncing');

      const csrf = document.querySelector('meta[name="csrf-token"]');
      const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      };
      if (csrf && csrf.content) {
        headers['X-CSRF-TOKEN'] = csrf.content;
      }

      fetch(this.previewUrl, {
        method: 'POST',
        headers: headers,
        body: JSON.stringify({
          content: content,
          content_format: 'markdown_v1',
        }),
        signal: this.previewAbortController.signal,
      })
        .then(res => {
          if (!res.ok) throw new Error('Preview error');
          return res.json();
        })
        .then(data => {
          const html = (data && data.data && data.data.html) || (data && data.html) || '';
          const doc = new DOMParser().parseFromString(html, 'text/html');
          this.previewSurface.replaceChildren(...doc.body.childNodes);
          this.instance.setSyncStatus('ready');
        })
        .catch(err => {
          if (err.name === 'AbortError') return;
          const errorDoc = new DOMParser().parseFromString(
            '<div class="rich-editor-preview-error"><p>' + this.labels.preview_error + '</p><button type="button" class="rich-editor-retry-btn">' + this.labels.retry + '</button></div>',
            'text/html'
          );
          this.previewSurface.replaceChildren(...errorDoc.body.childNodes);
          const retryBtn = this.previewSurface.querySelector('.rich-editor-retry-btn');
          if (retryBtn) {
            retryBtn.addEventListener('click', () => this.refreshPreview(true));
          }
          this.instance.setSyncStatus('error');
          this.instance.dispatchCustomEvent('rich-editor:error', {
            source: 'preview',
            message: this.labels.preview_error || '',
          });
        });
    };

    if (immediate) {
      runFetch();
    } else {
      this.previewDebounceTimer = setTimeout(runFetch, 300);
    }
  }

  debouncedPreview() {
    this.refreshPreview(false);
  }

  destroy() {
    if (this.previewAbortController) {
      this.previewAbortController.abort();
    }
    clearTimeout(this.previewDebounceTimer);
  }
}
