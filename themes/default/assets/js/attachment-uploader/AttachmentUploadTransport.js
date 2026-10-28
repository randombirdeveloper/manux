import { getCsrfToken, getExtension, showAlert } from './AttachmentFileValidator.js';
import { createItemElement, bindRemoveButton } from './AttachmentItemDom.js';

export function uploadSingleFile(file, options) {
  const { listContainer, uploadUrl, msgUploadError, msgConfirmDelete } = options;
  const tempId = 'att_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
  const ext = getExtension(file.name);
  const itemElement = createItemElement(tempId, file.name, file.size, ext, msgConfirmDelete);
  listContainer.appendChild(itemElement);

  const progressBar = itemElement.querySelector('[data-progress-bar]');
  const statusText = itemElement.querySelector('[data-status-text]');
  const thumbContainer = itemElement.querySelector('[data-thumb-container]');
  const removeBtn = itemElement.querySelector('[data-remove-btn]');

  const formData = new FormData();
  formData.append('file', file);

  const xhr = new XMLHttpRequest();
  xhr.open('POST', uploadUrl, true);
  xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

  xhr.upload.onprogress = function (event) {
    if (event.lengthComputable) {
      const percent = Math.round((event.loaded / event.total) * 100);
      if (progressBar) {
        progressBar.style.width = percent + '%';
      }
      if (statusText) {
        statusText.textContent = percent + '%';
      }
    }
  };

  const onAbortUpload = function () {
    xhr.abort();
    itemElement.remove();
  };

  xhr.onload = function () {
    if (removeBtn) {
      removeBtn.removeEventListener('click', onAbortUpload);
    }
    if (xhr.status >= 200 && xhr.status < 300) {
      try {
        const response = JSON.parse(xhr.responseText);
        const attachmentData = response.attachment || (response.data && response.data.attachment);
        if (attachmentData && attachmentData.id) {
          itemElement.classList.remove('is-uploading');
          itemElement.setAttribute('data-attachment-id', attachmentData.id);
          if (progressBar) {
            progressBar.remove();
          }
          if (statusText) {
            statusText.remove();
          }

          if (attachmentData.is_image && attachmentData.thumbnail_url && thumbContainer) {
            thumbContainer.textContent = '';
            const thumbImg = document.createElement('img');
            thumbImg.className = 'attachment-thumb';
            thumbImg.src = String(attachmentData.thumbnail_url);
            thumbImg.alt = '';
            thumbContainer.appendChild(thumbImg);
          }

          const hiddenInput = document.createElement('input');
          hiddenInput.type = 'hidden';
          hiddenInput.name = 'attachment_ids[]';
          hiddenInput.value = attachmentData.id;
          hiddenInput.setAttribute('data-attachment-input', attachmentData.id);
          itemElement.appendChild(hiddenInput);

          if (removeBtn) {
            bindRemoveButton(removeBtn, attachmentData.id, itemElement, uploadUrl, msgConfirmDelete);
          }
          return;
        }
      } catch (e) {}
    }

    itemElement.remove();
    showAlert('error', '', msgUploadError);
  };

  xhr.onerror = function () {
    itemElement.remove();
    showAlert('error', '', msgUploadError);
  };

  xhr.send(formData);

  if (removeBtn) {
    removeBtn.addEventListener('click', onAbortUpload, { once: true });
  }
}
