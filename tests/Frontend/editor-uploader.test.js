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
});
