import { getExtension, showAlert } from './attachment-uploader/AttachmentFileValidator.js';
import { bindRemoveButton } from './attachment-uploader/AttachmentItemDom.js';
import { uploadSingleFile } from './attachment-uploader/AttachmentUploadTransport.js';

export function initAttachmentUploader(root) {
  const container = root instanceof Element || root instanceof Document ? root : document;
  const uploader = container.querySelector('[data-attachment-uploader]') || (container instanceof Element && container.matches('[data-attachment-uploader]') ? container : null);
  if (!uploader || uploader.dataset.uploaderBound === 'true') {
    return;
  }
  uploader.dataset.uploaderBound = 'true';

  const dropzone = uploader.querySelector('[data-dropzone]');
  const fileInput = uploader.querySelector('[data-file-input]');
  const listContainer = uploader.querySelector('[data-attachment-list]');

  const uploadUrl = uploader.dataset.uploadUrl || window.__appConfig?.api?.attachments || '';
  const maxFiles = parseInt(uploader.dataset.maxFiles || '5', 10);
  const maxSizeBytes = parseInt(uploader.dataset.maxBytes || '5242880', 10);
  const allowedExtensions = (uploader.dataset.allowedExts || '').toLowerCase().split(',').map(function (e) { return e.trim(); });

  const msgTooLarge = uploader.dataset.msgTooLarge || '';
  const msgInvalidExt = uploader.dataset.msgInvalidExt || '';
  const msgLimitReached = uploader.dataset.msgLimitReached || '';
  const msgUploadError = uploader.dataset.msgUploadError || '';
  const msgConfirmDelete = uploader.dataset.msgConfirmDelete || '';

  function getCurrentCount() {
    return listContainer.querySelectorAll('[data-attachment-item]').length;
  }

  function handleFiles(files) {
    if (!files || files.length === 0) {
      return;
    }

    const currentCount = getCurrentCount();
    if (currentCount + files.length > maxFiles) {
      showAlert('warning', '', msgLimitReached.replace(':max', maxFiles.toString()));
      return;
    }

    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      const ext = getExtension(file.name);

      if (allowedExtensions.length > 0 && allowedExtensions[0] !== '' && allowedExtensions.indexOf(ext) === -1) {
        showAlert('error', '', msgInvalidExt.replace(':ext', ext));
        continue;
      }

      if (file.size > maxSizeBytes) {
        const maxMb = (maxSizeBytes / (1024 * 1024)).toFixed(0);
        showAlert('error', '', msgTooLarge.replace(':max', maxMb));
        continue;
      }

      uploadSingleFile(file, { listContainer, uploadUrl, msgUploadError, msgConfirmDelete });
    }
  }

  if (dropzone && fileInput) {
    dropzone.addEventListener('click', function (event) {
      if (event.target !== fileInput) {
        fileInput.click();
      }
    });

    fileInput.addEventListener('change', function () {
      handleFiles(fileInput.files);
      fileInput.value = '';
    });

    ['dragenter', 'dragover'].forEach(function (eventName) {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('is-dragover');
      });
    });

    ['dragleave', 'drop'].forEach(function (eventName) {
      dropzone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('is-dragover');
      });
    });

    dropzone.addEventListener('drop', function (e) {
      const dt = e.dataTransfer;
      if (dt && dt.files) {
        handleFiles(dt.files);
      }
    });
  }

  const existingItems = listContainer.querySelectorAll('[data-attachment-item]');
  existingItems.forEach(function (item) {
    const removeBtn = item.querySelector('[data-remove-btn]');
    const id = item.dataset.attachmentId;
    if (removeBtn && id) {
      bindRemoveButton(removeBtn, id, item, uploadUrl, msgConfirmDelete);
    }
  });
}

if (typeof window !== 'undefined') {
  window.initAttachmentUploader = initAttachmentUploader;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initAttachmentUploader();
    });
  } else {
    initAttachmentUploader();
  }

  document.addEventListener('htmx:after:swap', function (e) {
    initAttachmentUploader(e.target instanceof Element ? e.target : document);
  });
}
