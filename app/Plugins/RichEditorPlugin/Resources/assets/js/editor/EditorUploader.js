export class EditorUploader {
  constructor(instance) {
    this.instance = instance;
    this.uploadQueue = [];
    this.isUploading = false;
  }

  get container() {
    return this.instance.container;
  }

  get visualSurface() {
    return this.instance.visualSurface;
  }

  get sourceTextarea() {
    return this.instance.sourceTextarea;
  }

  get uploadUrl() {
    return this.instance.uploadUrl;
  }

  bindDragAndDrop() {
    const surfaces = [this.visualSurface, this.sourceTextarea].filter(Boolean);
    surfaces.forEach((el) => {
      el.addEventListener('dragover', (e) => {
        e.preventDefault();
        this.container.classList.add('is-dragover');
      });
      el.addEventListener('dragleave', (e) => {
        if (!this.container.contains(e.relatedTarget)) {
          this.container.classList.remove('is-dragover');
        }
      });
      el.addEventListener('drop', (e) => {
        e.preventDefault();
        this.container.classList.remove('is-dragover');
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        if (files && files.length > 0) {
          const imageFiles = Array.from(files).filter((f) => f.type.startsWith('image/'));
          imageFiles.forEach((file) => this.queueUpload(file));
        }
      });
    });
  }

  bindPaste() {
    const surfaces = [this.visualSurface, this.sourceTextarea].filter(Boolean);
    surfaces.forEach((el) => {
      el.addEventListener('paste', (e) => {
        const items = e.clipboardData ? e.clipboardData.items : null;
        if (!items) return;
        const imageFiles = [];
        for (let i = 0; i < items.length; i++) {
          if (items[i].type.startsWith('image/')) {
            const file = items[i].getAsFile();
            if (file) {
              imageFiles.push(file);
            }
          }
        }
        if (imageFiles.length > 0) {
          e.preventDefault();
          imageFiles.forEach((file) => this.queueUpload(file));
        }
      });
    });
  }

  queueUpload(file) {
    this.uploadQueue.push(file);
    if (!this.isUploading) {
      this.processNextInQueue();
    }
  }

  processNextInQueue() {
    if (this.uploadQueue.length === 0) {
      this.isUploading = false;
      this.instance.setSyncStatus('ready');
      return;
    }

    this.isUploading = true;
    const file = this.uploadQueue.shift();
    this.uploadFile(file);
  }

  uploadFile(file) {
    this.instance.setSyncStatus('syncing');
    const placeholderId = `uploading-${Date.now()}-${Math.random().toString(36).substring(2, 7)}`;
    const placeholderText = `![${this.instance.labels.uploading || 'Uploading...'} ${file.name}](${placeholderId})`;

    if (this.instance.currentMode !== 'visual' || !this.instance.editor) {
      this.instance.toolbarHandler.insertTextarea(placeholderText);
    }

    const formData = new FormData();
    formData.append('file', file);
    formData.append('image', file);
    if (this.instance.uploadRole) {
      formData.append('role', this.instance.uploadRole);
    }

    const xhr = new XMLHttpRequest();
    xhr.open('POST', this.uploadUrl, true);
    xhr.setRequestHeader('Accept', 'application/json');

    const csrf = document.querySelector('meta[name="csrf-token"]');
    if (csrf && csrf.content) {
      xhr.setRequestHeader('X-CSRF-TOKEN', csrf.content);
    }

    xhr.upload.onprogress = (e) => {
      if (e.lengthComputable) {
        this.instance.setSyncStatus('syncing');
      }
    };

    xhr.onload = () => {
      let data = {};
      try {
        data = JSON.parse(xhr.responseText);
      } catch (_) {}

      if (xhr.status === 401) {
        const authMsg = (data && (data.error || data.message)) || this.instance.labels.login_required_to_upload || this.instance.labels.upload_failed || '';
        this.handleUploadError(placeholderText, authMsg);
        const swalObj = typeof Swal !== 'undefined' ? Swal : (typeof window !== 'undefined' && window.Swal ? window.Swal : null);
        if (swalObj && typeof swalObj.fire === 'function') {
          swalObj.fire({
            icon: 'warning',
            text: authMsg,
          });
        }
      } else if (xhr.status >= 200 && xhr.status < 300) {
        const url = (data && data.data && data.data.url) || (data && data.url) || '';
        if (url) {
          this.replacePlaceholder(placeholderText, `![${file.name}](${url})`, url);
          this.instance.setSyncStatus('ready');
        } else {
          this.handleUploadError(placeholderText, (data && (data.error || data.message)) || this.instance.labels.upload_failed || '');
        }
      } else {
        this.handleUploadError(placeholderText, (data && (data.error || data.message)) || this.instance.labels.upload_failed || '');
      }
      this.processNextInQueue();
    };

    xhr.onerror = () => {
      this.handleUploadError(placeholderText, this.instance.labels.network_error || this.instance.labels.upload_failed || '');
      this.processNextInQueue();
    };

    xhr.send(formData);
  }

  replacePlaceholder(placeholderText, replacementText, url) {
    if (this.instance.currentMode === 'visual' && this.instance.editor) {
      this.instance.editor.chain().focus().setImage({ src: url }).run();
    } else if (this.sourceTextarea) {
      const val = this.sourceTextarea.value;
      if (val.includes(placeholderText)) {
        this.sourceTextarea.value = val.replace(placeholderText, replacementText);
        this.instance.updateCounters();
        this.instance.dispatchCustomEvent('rich-editor:change', this.instance.buildEventDetail());
      } else {
        this.instance.toolbarHandler.insertTextarea(replacementText);
      }
    }
  }

  handleUploadError(placeholderText, errorMsg) {
    this.instance.setSyncStatus('error');
    if (this.sourceTextarea) {
      const val = this.sourceTextarea.value;
      if (val.includes(placeholderText)) {
        this.sourceTextarea.value = val.replace(placeholderText, '');
        this.instance.updateCounters();
      }
    }
    this.instance.dispatchCustomEvent('rich-editor:error', {
      source: 'upload',
      message: errorMsg,
    });
  }
}
