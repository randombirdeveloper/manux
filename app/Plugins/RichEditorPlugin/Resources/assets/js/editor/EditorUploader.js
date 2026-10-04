export class EditorUploader {
  constructor(instance) {
    this.instance = instance;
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
    surfaces.forEach(el => {
      el.addEventListener('dragover', e => {
        e.preventDefault();
        this.container.classList.add('is-dragover');
      });
      el.addEventListener('dragleave', e => {
        if (!this.container.contains(e.relatedTarget)) {
          this.container.classList.remove('is-dragover');
        }
      });
      el.addEventListener('drop', e => {
        e.preventDefault();
        this.container.classList.remove('is-dragover');
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        if (files && files.length > 0 && files[0].type.startsWith('image/')) {
          this.uploadFile(files[0]);
        }
      });
    });
  }

  bindPaste() {
    const surfaces = [this.visualSurface, this.sourceTextarea].filter(Boolean);
    surfaces.forEach(el => {
      el.addEventListener('paste', e => {
        const items = e.clipboardData ? e.clipboardData.items : null;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
          if (items[i].type.startsWith('image/')) {
            const file = items[i].getAsFile();
            if (file) {
              e.preventDefault();
              this.uploadFile(file);
              break;
            }
          }
        }
      });
    });
  }

  uploadFile(file) {
    this.instance.setSyncStatus('syncing');
    const formData = new FormData();
    formData.append('file', file);
    formData.append('image', file);

    const csrf = document.querySelector('meta[name="csrf-token"]');
    const headers = {};
    if (csrf && csrf.content) {
      headers['X-CSRF-TOKEN'] = csrf.content;
    }

    fetch(this.uploadUrl, {
      method: 'POST',
      body: formData,
      headers: headers,
    })
      .then(res => res.json())
      .then(data => {
        const url = (data && data.data && data.data.url) || (data && data.url) || '';
        if (url) {
          if (this.instance.currentMode === 'visual' && this.instance.editor) {
            this.instance.editor.chain().focus().setImage({ src: url }).run();
          } else {
            this.instance.toolbarHandler.insertTextarea('![' + file.name + '](' + url + ')');
          }
          this.instance.setSyncStatus('ready');
        } else {
          this.instance.setSyncStatus('error');
        }
      })
      .catch(() => {
        this.instance.setSyncStatus('error');
      });
  }
}
