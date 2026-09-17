export function initBlogEditor(scope = document) {
    const editor = scope.querySelector('[data-blog-editor="true"]:not([data-bound="1"])');
    if (!editor) {
        return;
    }

    editor.setAttribute('data-bound', '1');

    const form = editor.querySelector('#blog-editor-form');
    const titleInput = editor.querySelector('#article-title');
    const contentTextarea = editor.querySelector('#article-content');
    const excerptTextarea = editor.querySelector('#article-excerpt');
    const versionInput = editor.querySelector('#blog-editor-version');
    const autosaveBadge = editor.querySelector('#autosave-status');
    const btnPreview = editor.querySelector('#btn-toggle-preview');
    const bodyContainer = editor.querySelector('#editor-body-container');
    const previewPane = editor.querySelector('#editor-live-preview');
    const coverFileInput = editor.querySelector('#cover-file-input');
    const coverPathInput = editor.querySelector('#cover-image-path');
    const coverPreviewBox = editor.querySelector('#cover-preview-box');
    const inlineImageInput = editor.querySelector('#inline-image-file-input');

    const autosaveUrl = editor.getAttribute('data-autosave-url') || '';
    const previewUrl = editor.getAttribute('data-preview-url') || '';
    const uploadUrl = editor.getAttribute('data-upload-url') || '';

    let isDirty = false;
    let autosaveTimeout = null;
    let isPreviewVisible = false;

    function markDirty() {
        isDirty = true;
        if (autosaveBadge) {
            autosaveBadge.classList.add('is-dirty');
        }
        triggerAutosave();
    }

    function triggerAutosave() {
        if (autosaveTimeout) {
            clearTimeout(autosaveTimeout);
        }
        autosaveTimeout = setTimeout(executeAutosave, 1500);
    }

    async function executeAutosave() {
        if (!titleInput || !contentTextarea) {
            return;
        }

        const title = titleInput.value.trim();
        if (!title) {
            return;
        }

        if (autosaveBadge) {
            autosaveBadge.classList.remove('is-dirty');
            autosaveBadge.classList.add('is-saving');
        }

        const formData = new FormData(form);

        try {
            const response = await fetch(autosaveUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (response.status === 409) {
                const data = await response.json();
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'warning',
                        title: data.error || '',
                        text: data.message || '',
                    });
                }
                return;
            }

            if (response.ok) {
                const data = await response.json();
                if (data.version && versionInput) {
                    versionInput.value = data.version;
                }
                isDirty = false;
                if (autosaveBadge) {
                    autosaveBadge.classList.remove('is-saving');
                }
            }
        } catch (err) {
            if (autosaveBadge) {
                autosaveBadge.classList.remove('is-saving');
            }
        }
    }

    if (titleInput) {
        titleInput.addEventListener('input', markDirty);
    }
    if (contentTextarea) {
        contentTextarea.addEventListener('input', () => {
            markDirty();
            if (isPreviewVisible) {
                updateLivePreview();
            }
        });
    }
    if (excerptTextarea) {
        excerptTextarea.addEventListener('input', markDirty);
    }

    const isAiCheckbox = editor.querySelector('#article-is-ai-generated');
    if (isAiCheckbox) {
        isAiCheckbox.addEventListener('change', markDirty);
    }

    const categoryCheckboxes = editor.querySelectorAll('input[name="category_ids[]"]');
    categoryCheckboxes.forEach((cb) => cb.addEventListener('change', markDirty));

    const tagsInput = editor.querySelector('#article-tags');
    if (tagsInput) {
        tagsInput.addEventListener('input', markDirty);
    }

    const formatButtons = editor.querySelectorAll('.blog-tb-btn[data-format]');
    formatButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const format = btn.getAttribute('data-format');
            if (format === 'image') {
                if (inlineImageInput) {
                    inlineImageInput.click();
                }
            } else {
                applyMarkdownFormat(format);
            }
        });
    });

    function applyMarkdownFormat(format) {
        if (!contentTextarea) return;

        const start = contentTextarea.selectionStart;
        const end = contentTextarea.selectionEnd;
        const text = contentTextarea.value;
        const selected = text.substring(start, end);
        let replacement = '';
        let cursorOffset = 0;

        switch (format) {
            case 'bold':
                replacement = `**${selected || 'metin'}**`;
                cursorOffset = selected ? replacement.length : 2;
                break;
            case 'italic':
                replacement = `*${selected || 'metin'}*`;
                cursorOffset = selected ? replacement.length : 1;
                break;
            case 'heading':
                replacement = `\n## ${selected || ''}\n`;
                cursorOffset = replacement.length;
                break;
            case 'quote':
                replacement = `\n> ${selected || ''}\n`;
                cursorOffset = replacement.length;
                break;
            case 'code':
                replacement = selected.includes('\n') ? `\n\`\`\`\n${selected}\n\`\`\`\n` : `\`${selected || ''}\``;
                cursorOffset = replacement.length;
                break;
            case 'link':
                replacement = `[${selected || ''}](https://)`;
                cursorOffset = replacement.length;
                break;
        }

        contentTextarea.setRangeText(replacement, start, end, 'end');
        contentTextarea.focus();
        markDirty();
    }

    if (inlineImageInput) {
        inlineImageInput.addEventListener('change', async () => {
            const file = inlineImageInput.files[0];
            if (!file) return;

            const uploadData = new FormData();
            uploadData.append('file', file);
            uploadData.append('role', 'inline');

            try {
                const res = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: uploadData,
                });
                const data = await res.json();
                if (data.success && data.url) {
                    const mdImage = `\n![${data.filename}](${data.url})\n`;
                    const start = contentTextarea.selectionStart;
                    contentTextarea.setRangeText(mdImage, start, start, 'end');
                    markDirty();
                }
            } catch (e) {
                if (window.Swal) {
                    window.Swal.fire({ icon: 'error', text: e?.message || '' });
                }
            }
        });
    }

    if (coverFileInput) {
        coverFileInput.addEventListener('change', async () => {
            const file = coverFileInput.files[0];
            if (!file) return;

            const uploadData = new FormData();
            uploadData.append('file', file);
            uploadData.append('role', 'cover');

            try {
                const res = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: uploadData,
                });
                const data = await res.json();
                if (data.success && data.url) {
                    if (coverPathInput) coverPathInput.value = data.url;
                    if (coverPreviewBox) coverPreviewBox.style.backgroundImage = `url(${data.url})`;
                    markDirty();
                }
            } catch (e) {
                if (window.Swal) {
                    window.Swal.fire({ icon: 'error', text: e?.message || '' });
                }
            }
        });
    }

    async function updateLivePreview() {
        if (!contentTextarea || !previewPane) return;
        const content = contentTextarea.value;

        try {
            const res = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ content }),
            });
            const data = await res.json();
            previewPane.innerHTML = data.html || '';
        } catch (e) {}
    }

    if (btnPreview) {
        btnPreview.addEventListener('click', () => {
            isPreviewVisible = !isPreviewVisible;
            if (bodyContainer) {
                bodyContainer.classList.toggle('is-split', isPreviewVisible);
            }
            if (previewPane) {
                previewPane.style.display = isPreviewVisible ? 'block' : 'none';
                if (isPreviewVisible) {
                    updateLivePreview();
                }
            }
        });
    }

    window.addEventListener('beforeunload', (e) => {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    if (form) {
        form.addEventListener('submit', () => {
            isDirty = false;
        });
    }
}

export function initBlogComments(scope = document) {
    const commentForms = scope.querySelectorAll('[data-blog-comment-form="true"]:not([data-bound="1"])');

    commentForms.forEach((cform) => {
        cform.setAttribute('data-bound', '1');

        const parentIdInput = cform.querySelector('#comment-parent-id');
        const replyIndicator = cform.querySelector('#reply-indicator');
        const replyTargetName = cform.querySelector('#reply-target-name');
        const btnCancelReply = cform.querySelector('#btn-cancel-reply');

        scope.querySelectorAll('.blog-comment__reply-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const replyToId = btn.getAttribute('data-reply-to');
                const author = btn.getAttribute('data-author-name') || '';

                if (parentIdInput) parentIdInput.value = replyToId;
                if (replyTargetName) replyTargetName.textContent = author;
                if (replyIndicator) replyIndicator.style.display = 'flex';

                cform.scrollIntoView({ behavior: 'smooth' });
                const textarea = cform.querySelector('textarea');
                if (textarea) textarea.focus();
            });
        });

        if (btnCancelReply) {
            btnCancelReply.addEventListener('click', () => {
                if (parentIdInput) parentIdInput.value = '';
                if (replyIndicator) replyIndicator.style.display = 'none';
            });
        }

        cform.addEventListener('submit', async (e) => {
            e.preventDefault();
            const actionUrl = cform.getAttribute('action');
            const formData = new FormData(cform);

            try {
                const res = await fetch(actionUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    if (window.Swal) {
                        await window.Swal.fire({
                            icon: 'success',
                            text: data.message || '',
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }
                    window.location.reload();
                } else {
                    if (window.Swal) {
                        window.Swal.fire({ icon: 'error', text: data.error || data.message || '' });
                    }
                }
            } catch (err) {
                if (window.Swal) {
                    window.Swal.fire({ icon: 'error', text: err?.message || '' });
                }
            }
        });
    });

    scope.querySelectorAll('[data-copy-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-copy-url') || window.location.href;
            const msg = btn.getAttribute('data-success-msg') || 'Copied';
            try {
                await navigator.clipboard.writeText(url);
                if (window.Swal) {
                    window.Swal.fire({ icon: 'success', text: msg, timer: 1500, showConfirmButton: false });
                }
            } catch (e) {}
        });
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initBlogEditor(document);
            initBlogComments(document);
        });
    } else {
        initBlogEditor(document);
        initBlogComments(document);
    }
    document.addEventListener('htmx:afterSwap', (e) => {
        initBlogEditor(e.detail.target || document);
        initBlogComments(e.detail.target || document);
    });
}
