import { formatBytes, escapeHtml, getIconForExtension, getCsrfToken } from './AttachmentFileValidator.js';

export function createItemElement(tempId, fileName, fileSize, ext, msgConfirmDelete) {
  const item = document.createElement('div');
  item.className = 'attachment-item is-uploading';
  item.setAttribute('data-attachment-item', '');
  item.setAttribute('data-temp-id', tempId);

  const iconClass = getIconForExtension(ext);
  item.innerHTML = [
    '<div class="attachment-thumb-icon" data-thumb-container>',
    '  <i class="fa-solid ' + iconClass + '"></i>',
    '</div>',
    '<div class="attachment-info">',
    '  <span class="attachment-name" title="' + escapeHtml(fileName) + '">' + escapeHtml(fileName) + '</span>',
    '  <div class="attachment-meta">',
    '    <span>' + formatBytes(fileSize) + '</span>',
    '    <span data-status-text class="text-primary">...</span>',
    '  </div>',
    '</div>',
    '<button type="button" class="attachment-remove-btn" data-remove-btn aria-label="' + escapeHtml(msgConfirmDelete) + '">',
    '  <i class="fa-solid fa-xmark"></i>',
    '</button>',
    '<div class="attachment-progress-bar" data-progress-bar></div>'
  ].join('');

  return item;
}

export function deleteAttachment(attachmentId, itemElement, uploadUrl) {
  const deleteUrl = uploadUrl + '/' + attachmentId;
  const xhr = new XMLHttpRequest();
  xhr.open('DELETE', deleteUrl, true);
  xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

  xhr.onload = function () {
    itemElement.remove();
  };
  xhr.onerror = function () {
    itemElement.remove();
  };
  xhr.send();
}

export function bindRemoveButton(btn, attachmentId, itemElement, uploadUrl, msgConfirmDelete) {
  btn.addEventListener('click', function () {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: msgConfirmDelete,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: 'rgba(255, 255, 255, 0.15)',
      }).then(function (result) {
        if (result.isConfirmed) {
          deleteAttachment(attachmentId, itemElement, uploadUrl);
        }
      });
    } else {
      deleteAttachment(attachmentId, itemElement, uploadUrl);
    }
  });
}
