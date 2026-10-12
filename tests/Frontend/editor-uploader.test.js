import { describe, it, expect, beforeEach, vi } from 'vitest';
import { EditorUploader } from '../../app/Plugins/RichEditorPlugin/Resources/assets/js/editor/EditorUploader.js';

describe('EditorUploader', () => {
  let container;
  let textarea;
  let mockInstance;
  let uploader;

  beforeEach(() => {
    document.body.innerHTML = '';
    container = document.createElement('div');
    textarea = document.createElement('textarea');
    container.appendChild(textarea);
    document.body.appendChild(container);

    mockInstance = {
      container,
      sourceTextarea: textarea,
      visualSurface: null,
      uploadUrl: '/api/v1/attachments',
      uploadRole: '',
      currentMode: 'markdown',
      labels: {
        uploading: 'Uploading...',
        upload_failed: 'Upload failed',
        sync_error: 'Sync error',
      },
      setSyncStatus: vi.fn(),
      updateCounters: vi.fn(),
      dispatchCustomEvent: vi.fn(),
      buildEventDetail: vi.fn().mockReturnValue({}),
      toolbarHandler: {
        insertTextarea: vi.fn().mockImplementation((text) => {
          textarea.value += text;
        }),
      },
    };

    uploader = new EditorUploader(mockInstance);
  });

  it('queues multiple files and processes sequentially', () => {
    const file1 = new File(['1'], 'img1.png', { type: 'image/png' });
    const file2 = new File(['2'], 'img2.png', { type: 'image/png' });

    uploader.queueUpload(file1);
    uploader.queueUpload(file2);

    expect(uploader.isUploading).toBe(true);
  });

  it('binds drag and drop listeners on surface elements', () => {
    uploader.bindDragAndDrop();

    const dragOverEvent = new Event('dragover', { cancelable: true });
    textarea.dispatchEvent(dragOverEvent);
    expect(container.classList.contains('is-dragover')).toBe(true);

    const dropEvent = new Event('drop', { cancelable: true });
    textarea.dispatchEvent(dropEvent);
    expect(container.classList.contains('is-dragover')).toBe(false);
  });

  it('triggers SweetAlert2 on 401 unauthorized status', () => {
    const swalFire = vi.fn();
    window.Swal = { fire: swalFire };
    mockInstance.labels.login_required_to_upload = 'Login required';

    let lastInstance = null;
    class MockXhr {
      constructor() {
        this.open = vi.fn();
        this.setRequestHeader = vi.fn();
        this.send = vi.fn();
        this.upload = {};
        this.status = 401;
        this.responseText = JSON.stringify({ message: 'Unauthorized upload' });
        this.onload = null;
        lastInstance = this;
      }
    }
    vi.stubGlobal('XMLHttpRequest', MockXhr);

    const file = new File(['1'], 'img.png', { type: 'image/png' });
    uploader.uploadFile(file);
    lastInstance.onload();

    expect(mockInstance.setSyncStatus).toHaveBeenCalledWith('error');
    expect(swalFire).toHaveBeenCalledWith({
      icon: 'warning',
      text: 'Unauthorized upload',
    });
  });
});
