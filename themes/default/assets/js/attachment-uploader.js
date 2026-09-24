(function () {
    'use strict';

    function initAttachmentUploader(root) {
        const container = root instanceof Element || root instanceof Document ? root : document;
        const uploader = container.querySelector('[data-attachment-uploader]') || (container instanceof Element && container.matches('[data-attachment-uploader]') ? container : null);
        if (!uploader || uploader.dataset.uploaderBound === 'true') {
            return;
        }
        uploader.dataset.uploaderBound = 'true';

        const dropzone = uploader.querySelector('[data-dropzone]');
        const fileInput = uploader.querySelector('[data-file-input]');
        const listContainer = uploader.querySelector('[data-attachment-list]');
        const form = uploader.closest('form');

        const uploadUrl = uploader.dataset.uploadUrl || '/api/v1/attachments';
        const maxFiles = parseInt(uploader.dataset.maxFiles || '5', 10);
        const maxSizeBytes = parseInt(uploader.dataset.maxBytes || '5242880', 10);
        const allowedExtensions = (uploader.dataset.allowedExts || '').toLowerCase().split(',').map(function (e) { return e.trim(); });

        const msgTooLarge = uploader.dataset.msgTooLarge || '';
        const msgInvalidExt = uploader.dataset.msgInvalidExt || '';
        const msgLimitReached = uploader.dataset.msgLimitReached || '';
        const msgUploadError = uploader.dataset.msgUploadError || '';
        const msgConfirmDelete = uploader.dataset.msgConfirmDelete || '';

        function getCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function showAlert(icon, title, text) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    icon: icon,
                    title: title,
                    text: text,
                    confirmButtonColor: 'var(--color-primary, #6366f1)',
                });
            }
        }

        function getCurrentCount() {
            return listContainer.querySelectorAll('[data-attachment-item]').length;
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        }

        function getExtension(filename) {
            const parts = filename.split('.');
            return parts.length > 1 ? parts.pop().toLowerCase() : '';
        }

        function getIconForExtension(ext) {
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif'].indexOf(ext) !== -1) {
                return 'fa-image';
            }
            if (['pdf'].indexOf(ext) !== -1) {
                return 'fa-file-pdf';
            }
            if (['zip', 'rar', 'tar', 'gz', '7z'].indexOf(ext) !== -1) {
                return 'fa-file-zipper';
            }
            if (['txt', 'md', 'doc', 'docx'].indexOf(ext) !== -1) {
                return 'fa-file-lines';
            }
            return 'fa-file';
        }

        function createItemElement(tempId, fileName, fileSize, ext) {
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

        function escapeHtml(string) {
            const div = document.createElement('div');
            div.textContent = string;
            return div.innerHTML;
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

                uploadSingleFile(file);
            }
        }

        function uploadSingleFile(file) {
            const tempId = 'att_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
            const ext = getExtension(file.name);
            const itemElement = createItemElement(tempId, file.name, file.size, ext);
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

            xhr.onload = function () {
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

                            if (attachmentData.is_image && attachmentData.thumbnail_url) {
                                thumbContainer.innerHTML = '<img class="attachment-thumb" src="' + attachmentData.thumbnail_url + '" alt="">';
                            }

                            const hiddenInput = document.createElement('input');
                            hiddenInput.type = 'hidden';
                            hiddenInput.name = 'attachment_ids[]';
                            hiddenInput.value = attachmentData.id;
                            hiddenInput.setAttribute('data-attachment-input', attachmentData.id);
                            itemElement.appendChild(hiddenInput);

                            bindRemoveButton(removeBtn, attachmentData.id, itemElement);
                            return;
                        }
                    } catch (e) {
                    }
                }

                itemElement.remove();
                showAlert('error', '', msgUploadError);
            };

            xhr.onerror = function () {
                itemElement.remove();
                showAlert('error', '', msgUploadError);
            };

            xhr.send(formData);

            removeBtn.addEventListener('click', function () {
                xhr.abort();
                itemElement.remove();
            }, { once: true });
        }

        function bindRemoveButton(btn, attachmentId, itemElement) {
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
                            deleteAttachment(attachmentId, itemElement);
                        }
                    });
                } else {
                    deleteAttachment(attachmentId, itemElement);
                }
            });
        }

        function deleteAttachment(attachmentId, itemElement) {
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
                bindRemoveButton(removeBtn, id, item);
            }
        });
    }

    if (typeof window !== 'undefined') {
        window.initAttachmentUploader = initAttachmentUploader;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAttachmentUploader();
        });
    } else {
        initAttachmentUploader();
    }

    document.addEventListener('htmx:afterSwap', function (e) {
        initAttachmentUploader(e.target instanceof Element ? e.target : document);
    });
})();
