(() => {
    'use strict';

    class RichEditorInstance {
        constructor(container) {
            this.container = container;
            this.textarea = container.querySelector('[data-rich-editor-source]') || container.querySelector('textarea');
            this.previewSurface = container.querySelector('[data-rich-editor-preview]');
            this.toolbar = container.querySelector('[data-rich-editor-toolbar]');
            this.writePane = container.querySelector('[data-pane="write"]');
            this.previewPane = container.querySelector('[data-pane="preview"]');
            this.statusBadge = container.querySelector('[data-preview-status]');
            this.statusTextEl = container.querySelector('[data-preview-status-text]');
            this.statusIndicator = container.querySelector('[data-preview-indicator]');
            this.desktopPreviewToggle = container.querySelector('[data-action="toggle-desktop-preview"]') || container.querySelector('[data-action="toggle-preview"]');

            this.previewUrl = container.dataset.previewUrl || window.__appConfig?.api?.markdownPreview || '';
            this.uploadUrl = container.dataset.uploadUrl || window.__appConfig?.api?.attachments || '';
            this.importUrl = container.dataset.importUrl || window.__appConfig?.api?.attachmentsImport || '';
            this.mentionUrl = container.dataset.mentionUrl || window.__appConfig?.api?.mentionSearch || '';
            this.emojiUrl = container.dataset.emojiUrl || window.__appConfig?.api?.emojis || '';

            this.labels = {
                ready: this.container.dataset.labelReady || '',
                updating: this.container.dataset.labelUpdating || '',
                empty: this.container.dataset.labelEmpty || '',
                error: this.container.dataset.labelError || '',
                retry: this.container.dataset.labelRetry || '',
                uploadError: this.container.dataset.labelUploadError || '',
                uploadFailed: this.container.dataset.labelUploadFailed || '',
                networkError: this.container.dataset.labelNetworkError || '',
                emoji: this.container.dataset.labelEmoji || '',
            };

            this.previewAbortController = null;
            this.previewDebounceTimer = null;
            this.isDesktopPreviewHidden = false;
            this.activeMobileTab = 'write';
            this.lastSuccessfulHtml = '';

            this.init();
        }

        init() {
            if (this.container.dataset.richEditorInit === 'true') {
                return;
            }
            this.container.dataset.richEditorInit = 'true';
            this.container._richEditorInstance = this;

            this.bindToolbar();
            this.bindMobileTabs();
            this.bindInputEvents();
            this.bindDragAndDrop();
            this.bindPaste();
            this.bindEmbedPlayerClicks();
            this.updateCounters();
            this.switchTab('write');

            if (this.textarea && this.textarea.value.trim() !== '') {
                this.refreshPreview(false);
            } else {
                this.setPreviewStatus('empty');
            }

            this.dispatchCustomEvent('rich-editor:ready', {
                instance: this,
                value: this.getValue()
            });
        }

        getValue() {
            return this.textarea ? this.textarea.value : '';
        }

        setValue(val) {
            if (!this.textarea) return;
            this.textarea.value = String(val);
            this.updateCounters();
            this.refreshPreview();
            this.dispatchCustomEvent('rich-editor:change', {
                value: this.getValue(),
                words: this.getWordCount(),
                chars: this.textarea.value.length
            });
        }

        focus() {
            if (this.textarea) {
                this.textarea.focus();
            }
        }

        getPreviewHtml() {
            return this.previewSurface ? this.previewSurface.innerHTML : '';
        }

        destroy() {
            if (this.previewAbortController) {
                this.previewAbortController.abort();
            }
            clearTimeout(this.previewDebounceTimer);
            delete this.container._richEditorInstance;
            this.container.dataset.richEditorInit = 'false';
        }

        dispatchCustomEvent(eventName, detail) {
            const ev = new CustomEvent(eventName, {
                bubbles: true,
                cancelable: true,
                detail: detail
            });
            this.container.dispatchEvent(ev);
        }

        bindToolbar() {
            if (!this.toolbar) return;

            this.toolbar.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-action]');
                if (!btn) return;
                if (btn.hasAttribute('data-rich-editor-tab')) return;
                e.preventDefault();
                const action = btn.dataset.action;
                this.executeAction(action, btn);
            });
        }

        bindTabs() {
            const tabs = this.container.querySelectorAll('[data-rich-editor-tab]');
            tabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    const targetMode = tab.dataset.richEditorTab;
                    if (targetMode === 'code' && this.activeMobileTab === 'code') {
                        this.switchTab('write');
                    } else {
                        this.switchTab(targetMode);
                    }
                });
            });
        }

        bindMobileTabs() {
            this.bindTabs();
        }

        switchTab(mode) {
            this.activeMobileTab = mode;
            const tabs = this.container.querySelectorAll('[data-rich-editor-tab]');
            tabs.forEach(t => {
                const isActive = t.dataset.richEditorTab === mode;
                t.classList.toggle('is-active', isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            if (mode === 'write') {
                this.container.classList.remove('is-code-mode');
                if (this.textarea) {
                    this.textarea.classList.remove('is-code-view');
                }
                if (this.writePane) {
                    this.writePane.classList.remove('is-tab-hidden', 'hidden');
                }
                if (this.previewPane) {
                    this.previewPane.classList.add('is-tab-hidden', 'hidden');
                }
                this.focus();
            } else if (mode === 'code') {
                this.container.classList.add('is-code-mode');
                if (this.textarea) {
                    this.textarea.classList.add('is-code-view');
                }
                if (this.writePane) {
                    this.writePane.classList.remove('is-tab-hidden', 'hidden');
                }
                if (this.previewPane) {
                    this.previewPane.classList.add('is-tab-hidden', 'hidden');
                }
                this.focus();
            } else {
                this.container.classList.remove('is-code-mode');
                if (this.textarea) {
                    this.textarea.classList.remove('is-code-view');
                }
                if (this.writePane) {
                    this.writePane.classList.add('is-tab-hidden', 'hidden');
                }
                if (this.previewPane) {
                    this.previewPane.classList.remove('is-tab-hidden', 'hidden');
                }
                if (this.textarea && this.textarea.value.trim() !== '') {
                    this.renderInstantClientPreview();
                }
                this.refreshPreview(false);
            }

            if (this.desktopPreviewToggle) {
                const isPreview = mode === 'preview';
                this.desktopPreviewToggle.setAttribute('aria-pressed', isPreview ? 'true' : 'false');
                this.desktopPreviewToggle.classList.toggle('is-active', isPreview);
            }

            this.dispatchCustomEvent('rich-editor:mode-change', { mode });
        }

        switchMobileTab(mode) {
            this.switchTab(mode);
        }

        executeAction(action, triggerBtn) {
            switch (action) {
                case 'bold':
                    this.wrapSelection('**', '**');
                    break;
                case 'italic':
                    this.wrapSelection('*', '*');
                    break;
                case 'underline':
                    this.wrapSelection('[u]', '[/u]');
                    break;
                case 'strike':
                    this.wrapSelection('~~', '~~');
                    break;
                case 'code':
                    this.handleCodeFormatting();
                    break;
                case 'quote':
                    this.prependLine('> ');
                    break;
                case 'heading-2':
                    this.prependLine('## ');
                    break;
                case 'heading-3':
                    this.prependLine('### ');
                    break;
                case 'bullet-list':
                    this.prependLine('- ');
                    break;
                case 'ordered-list':
                    this.prependLine('1. ');
                    break;
                case 'task-list':
                    this.prependLine('- [ ] ');
                    break;
                case 'insert-table':
                    this.insertTable();
                    break;
                case 'link':
                    this.promptLink();
                    break;
                case 'insert-spoiler':
                    this.promptSpoiler();
                    break;
                case 'insert-video':
                    this.promptVideo();
                    break;
                case 'upload-image':
                    this.promptImageUpload();
                    break;
                case 'emoji-picker':
                    this.toggleEmojiPicker();
                    break;
                case 'toggle-source':
                    if (this.activeMobileTab === 'code') {
                        this.switchTab('write');
                    } else {
                        this.switchTab('code');
                    }
                    break;
                case 'toggle-preview':
                case 'toggle-desktop-preview':
                    this.toggleDesktopPreview(triggerBtn);
                    break;
            }
        }

        toggleDesktopPreview(btn) {
            const nextMode = this.activeMobileTab === 'write' ? 'preview' : 'write';
            this.switchTab(nextMode);
        }

        bindInputEvents() {
            if (!this.textarea) return;

            this.textarea.addEventListener('input', () => {
                this.updateCounters();
                this.refreshPreview(true);
                this.dispatchCustomEvent('rich-editor:change', {
                    value: this.getValue(),
                    words: this.getWordCount(),
                    chars: this.textarea.value.length
                });
            });

            this.textarea.addEventListener('keydown', (e) => {
                if (e.key === 'Tab') {
                    e.preventDefault();
                    this.insertTextAtCursor('    ');
                }
            });
        }

        bindDragAndDrop() {
            const dropTarget = this.container;
            ['dragenter', 'dragover'].forEach(eventName => {
                dropTarget.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropTarget.classList.add('is-drag-over');
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropTarget.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropTarget.classList.remove('is-drag-over');
                });
            });

            dropTarget.addEventListener('drop', (e) => {
                const files = e.dataTransfer ? e.dataTransfer.files : null;
                if (files && files.length > 0) {
                    this.uploadFiles(files);
                }
            });
        }

        bindPaste() {
            if (!this.textarea) return;

            this.textarea.addEventListener('paste', (e) => {
                const clipboardData = e.clipboardData;
                if (!clipboardData) return;

                if (clipboardData.files && clipboardData.files.length > 0) {
                    const hasImage = Array.from(clipboardData.files).some(f => f.type.startsWith('image/'));
                    if (hasImage) {
                        e.preventDefault();
                        this.uploadFiles(clipboardData.files);
                        return;
                    }
                }

                const text = clipboardData.getData('text/plain');
                if (text && this.isMediaUrl(text.trim())) {
                    e.preventDefault();
                    this.convertMediaUrlToEmbed(text.trim());
                }
            });
        }

        bindEmbedPlayerClicks() {
            this.container.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-action="load-embed"]');
                if (!btn) return;
                const embedContainer = btn.closest('[data-embed-src]');
                if (!embedContainer) return;

                const src = embedContainer.dataset.embedSrc;
                if (!src) return;

                const iframe = document.createElement('iframe');
                iframe.src = src;
                iframe.className = 'w-full h-full border-0 rounded-2xl';
                iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
                iframe.setAttribute('allowfullscreen', 'true');
                iframe.setAttribute('loading', 'lazy');

                embedContainer.replaceChildren(iframe);
            });
        }

        wrapSelection(before, after) {
            if (!this.textarea) return;
            const start = this.textarea.selectionStart || 0;
            const end = this.textarea.selectionEnd || 0;
            const val = this.textarea.value;
            const selected = val.substring(start, end);
            const replacement = before + (selected || '') + after;

            this.textarea.value = val.substring(0, start) + replacement + val.substring(end);
            this.focus();
            if (selected) {
                this.textarea.selectionStart = start + before.length;
                this.textarea.selectionEnd = start + before.length + selected.length;
            } else {
                this.textarea.selectionStart = this.textarea.selectionEnd = start + before.length;
            }

            this.onContentModified();
        }

        handleCodeFormatting() {
            if (!this.textarea) return;
            const start = this.textarea.selectionStart || 0;
            const end = this.textarea.selectionEnd || 0;
            const val = this.textarea.value;
            const selected = val.substring(start, end);

            if (selected.includes('\n')) {
                this.wrapSelection("```\n", "\n```");
            } else {
                this.wrapSelection('`', '`');
            }
        }

        prependLine(prefix) {
            if (!this.textarea) return;
            const start = this.textarea.selectionStart || 0;
            const end = this.textarea.selectionEnd || 0;
            const val = this.textarea.value;
            const lineStart = val.lastIndexOf('\n', start - 1) + 1;

            this.textarea.value = val.substring(0, lineStart) + prefix + val.substring(lineStart);
            this.focus();
            this.textarea.selectionStart = start + prefix.length;
            this.textarea.selectionEnd = end + prefix.length;

            this.onContentModified();
        }

        insertTextAtCursor(text) {
            if (!this.textarea) return;
            const start = this.textarea.selectionStart || 0;
            const end = this.textarea.selectionEnd || 0;
            const val = this.textarea.value;

            this.textarea.value = val.substring(0, start) + text + val.substring(end);
            this.focus();
            this.textarea.selectionStart = this.textarea.selectionEnd = start + text.length;

            this.onContentModified();
        }

        onContentModified() {
            this.updateCounters();
            this.refreshPreview(true);
            this.dispatchCustomEvent('rich-editor:change', {
                value: this.getValue(),
                words: this.getWordCount(),
                chars: this.textarea.value.length
            });
        }

        insertTable() {
            const tableTemplate = "\n| Header 1 | Header 2 | Header 3 |\n| --- | --- | --- |\n| Cell 1 | Cell 2 | Cell 3 |\n| Cell 4 | Cell 5 | Cell 6 |\n\n";
            this.insertTextAtCursor(tableTemplate);
        }

        promptLink() {
            const swal = window.AppNotify?.getSwal ? window.AppNotify.getSwal(false) : (typeof Swal !== 'undefined' ? Swal : null);
            if (!swal) {
                this.wrapSelection('[', '](https://)');
                return;
            }

            swal.fire({
                title: this.container.dataset.swalLinkTitle || '',
                input: 'url',
                inputPlaceholder: this.container.dataset.swalLinkPlaceholder || '',
                showCancelButton: true,
                confirmButtonText: this.container.dataset.swalConfirm || '',
                cancelButtonText: this.container.dataset.swalCancel || '',
                customClass: {
                    popup: 'card rounded-2xl p-6 bg-surface-elevated text-foreground border border-border shadow-2xl',
                    confirmButton: 'btn btn--primary px-4 py-2 rounded-xl font-semibold',
                    cancelButton: 'btn btn--outline px-4 py-2 rounded-xl mr-2',
                    input: 'form-input w-full rounded-xl mt-3',
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    this.wrapSelection('[', `](${result.value})`);
                }
            });
        }

        promptSpoiler() {
            const swal = window.AppNotify?.getSwal ? window.AppNotify.getSwal(false) : (typeof Swal !== 'undefined' ? Swal : null);
            if (!swal) {
                this.wrapSelection('[spoiler]', '[/spoiler]');
                return;
            }

            swal.fire({
                title: this.container.dataset.swalSpoilerTitle || '',
                html: `
                    <div class="flex flex-col gap-3 text-left mt-2">
                        <label class="text-xs font-semibold text-muted">Type</label>
                        <select id="swal-spoiler-type" class="form-select rounded-xl bg-surface border border-border p-2.5 text-sm w-full">
                            <option value="collapse">Collapsible Box</option>
                            <option value="blur">Inline Blur</option>
                        </select>
                        <label class="text-xs font-semibold text-muted mt-2">Title</label>
                        <input id="swal-spoiler-title" class="form-input rounded-xl bg-surface border border-border p-2.5 text-sm w-full" placeholder="Spoiler Warning..." />
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: this.container.dataset.swalInsert || '',
                cancelButtonText: this.container.dataset.swalCancel || '',
                customClass: {
                    popup: 'card rounded-2xl p-6 bg-surface-elevated text-foreground border border-border shadow-2xl',
                    confirmButton: 'btn btn--primary px-4 py-2 rounded-xl font-semibold',
                    cancelButton: 'btn btn--outline px-4 py-2 rounded-xl mr-2',
                },
                preConfirm: () => {
                    const typeEl = document.getElementById('swal-spoiler-type');
                    const titleEl = document.getElementById('swal-spoiler-title');
                    return {
                        type: typeEl ? typeEl.value : 'collapse',
                        title: titleEl ? titleEl.value.trim() : ''
                    };
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    if (result.value.type === 'blur') {
                        this.wrapSelection('[spoiler type="blur"]', '[/spoiler]');
                    } else if (result.value.title) {
                        this.wrapSelection(`[spoiler title="${result.value.title}"]`, '[/spoiler]');
                    } else {
                        this.wrapSelection('[spoiler]', '[/spoiler]');
                    }
                }
            });
        }

        promptVideo() {
            const swal = window.AppNotify?.getSwal ? window.AppNotify.getSwal(false) : (typeof Swal !== 'undefined' ? Swal : null);
            if (!swal) return;

            swal.fire({
                title: this.container.dataset.swalVideoTitle || '',
                input: 'url',
                inputPlaceholder: this.container.dataset.swalVideoPlaceholder || '',
                showCancelButton: true,
                confirmButtonText: this.container.dataset.swalEmbed || '',
                cancelButtonText: this.container.dataset.swalCancel || '',
                customClass: {
                    popup: 'card rounded-2xl p-6 bg-surface-elevated text-foreground border border-border shadow-2xl',
                    confirmButton: 'btn btn--primary px-4 py-2 rounded-xl font-semibold',
                    cancelButton: 'btn btn--outline px-4 py-2 rounded-xl mr-2',
                    input: 'form-input w-full rounded-xl mt-3',
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    this.convertMediaUrlToEmbed(result.value.trim());
                }
            });
        }

        promptImageUpload() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/jpeg,image/png,image/gif,image/webp';
            input.multiple = true;
            input.onchange = () => {
                if (input.files && input.files.length > 0) {
                    this.uploadFiles(input.files);
                }
            };
            input.click();
        }

        uploadFiles(files) {
            const swal = window.AppNotify?.getSwal ? window.AppNotify.getSwal(false) : (typeof Swal !== 'undefined' ? Swal : null);
            Array.from(files).forEach(file => {
                if (!file.type.startsWith('image/')) return;

                const formData = new FormData();
                formData.append('file', file);

                const csrf = document.querySelector('input[name="_token"]') || document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrf ? (csrf.value || csrf.getAttribute('content')) : '';
                if (csrfToken) {
                    formData.append('_token', csrfToken);
                }

                this.setPreviewStatus('updating');

                fetch(this.uploadUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                })
                .then(res => res.json())
                .then(data => {
                    const md = data.markdown || (data.attachment ? data.attachment.markdown : (data.url ? `![${file.name}](${data.url})` : null));
                    if (md) {
                        this.insertTextAtCursor(`\n${md}\n`);
                    } else if (data.error && swal) {
                        swal.fire({ icon: 'error', title: this.labels.uploadError, text: data.error });
                    }
                })
                .catch(() => {
                    if (swal) {
                        swal.fire({ icon: 'error', title: this.labels.uploadFailed, text: this.labels.networkError });
                    }
                })
                .finally(() => {
                    this.refreshPreview(false);
                });
            });
        }

        toggleEmojiPicker() {
            const swal = window.AppNotify?.getSwal ? window.AppNotify.getSwal(false) : (typeof Swal !== 'undefined' ? Swal : null);
            fetch(this.emojiUrl)
                .then(res => res.json())
                .then(catalog => {
                    const emojis = catalog.smileys || catalog.symbols || [];
                    const html = emojis.slice(0, 30).map(e => `<button type="button" class="btn-emoji rich-editor-tool-btn text-2xl p-2" data-char="${e.char}">${e.char}</button>`).join('');

                    if (swal) {
                        swal.fire({
                            title: this.labels.emoji,
                            html: `<div class="grid grid-cols-6 gap-2 p-2">${html}</div>`,
                            showConfirmButton: false,
                            showCancelButton: true,
                            customClass: {
                                popup: 'card rounded-2xl p-4 bg-surface-elevated text-foreground border border-border shadow-2xl',
                                cancelButton: 'btn btn--outline px-4 py-2 rounded-xl mt-3',
                            },
                            didOpen: () => {
                                const popup = swal.getPopup();
                                if (!popup) return;
                                popup.querySelectorAll('.btn-emoji').forEach(btn => {
                                    btn.addEventListener('click', () => {
                                        this.insertTextAtCursor(btn.dataset.char);
                                        swal.close();
                                    });
                                });
                            }
                        });
                    }
                })
                .catch(() => {});
        }

        isMediaUrl(url) {
            return /(?:youtube\.com|youtu\.be|vimeo\.com|twitch\.tv)/i.test(url);
        }

        convertMediaUrlToEmbed(url) {
            let provider = '';
            let id = '';
            let kind = 'video';

            if (/youtu\.be\/([a-zA-Z0-9_-]+)/i.test(url)) {
                provider = 'youtube';
                id = url.match(/youtu\.be\/([a-zA-Z0-9_-]+)/i)[1];
            } else if (/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/i.test(url)) {
                provider = 'youtube';
                id = url.match(/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/i)[1];
            } else if (/youtube\.com\/shorts\/([a-zA-Z0-9_-]+)/i.test(url)) {
                provider = 'youtube';
                id = url.match(/youtube\.com\/shorts\/([a-zA-Z0-9_-]+)/i)[1];
            } else if (/vimeo\.com\/([0-9]+)/i.test(url)) {
                provider = 'vimeo';
                id = url.match(/vimeo\.com\/([0-9]+)/i)[1];
            } else if (/twitch\.tv\/videos\/([0-9]+)/i.test(url)) {
                provider = 'twitch';
                id = url.match(/twitch\.tv\/videos\/([0-9]+)/i)[1];
            } else if (/clips\.twitch\.tv\/([a-zA-Z0-9_-]+)/i.test(url)) {
                provider = 'twitch';
                id = url.match(/clips\.twitch\.tv\/([a-zA-Z0-9_-]+)/i)[1];
                kind = 'clip';
            }

            if (provider && id) {
                const embedTag = `\n[[embed provider="${provider}" id="${id}" kind="${kind}"]]\n`;
                this.insertTextAtCursor(embedTag);
            } else {
                this.insertTextAtCursor(url);
            }
        }

        refreshPreview(debounced = true) {
            clearTimeout(this.previewDebounceTimer);
            if (debounced) {
                this.previewDebounceTimer = setTimeout(() => this.fetchPreview(), 300);
            } else {
                this.fetchPreview();
            }
        }

        setSurfaceContent(markup) {
            if (!this.previewSurface) return;
            const doc = new DOMParser().parseFromString(markup, 'text/html');
            this.previewSurface.replaceChildren(...Array.from(doc.body.childNodes).map(n => document.importNode(n, true)));
        }

        escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        renderClientMarkdown(raw) {
            if (!raw || raw.trim() === '') {
                return '';
            }
            const escaped = this.escapeHtml(raw);
            const lines = escaped.split('\n');
            const output = [];
            let inCodeBlock = false;
            let codeBuffer = [];
            let inList = false;

            for (let i = 0; i < lines.length; i++) {
                const line = lines[i];
                if (line.startsWith('```')) {
                    if (inCodeBlock) {
                        output.push('<pre><code>' + codeBuffer.join('\n') + '</code></pre>');
                        codeBuffer = [];
                        inCodeBlock = false;
                    } else {
                        if (inList) {
                            output.push('</ul>');
                            inList = false;
                        }
                        inCodeBlock = true;
                    }
                    continue;
                }
                if (inCodeBlock) {
                    codeBuffer.push(line);
                    continue;
                }
                if (line.startsWith('# ')) {
                    if (inList) { output.push('</ul>'); inList = false; }
                    output.push('<h1>' + line.slice(2) + '</h1>');
                } else if (line.startsWith('## ')) {
                    if (inList) { output.push('</ul>'); inList = false; }
                    output.push('<h2>' + line.slice(3) + '</h2>');
                } else if (line.startsWith('### ')) {
                    if (inList) { output.push('</ul>'); inList = false; }
                    output.push('<h3>' + line.slice(4) + '</h3>');
                } else if (line.startsWith('&gt; ')) {
                    if (inList) { output.push('</ul>'); inList = false; }
                    output.push('<blockquote>' + line.slice(5) + '</blockquote>');
                } else if (line.startsWith('- ') || line.startsWith('* ')) {
                    if (!inList) {
                        output.push('<ul>');
                        inList = true;
                    }
                    output.push('<li>' + line.slice(2) + '</li>');
                } else if (line.trim() === '') {
                    if (inList) {
                        output.push('</ul>');
                        inList = false;
                    }
                } else {
                    if (inList) {
                        output.push('</ul>');
                        inList = false;
                    }
                    let parsed = line;
                    parsed = parsed.replace(new RegExp('\\*\\*([^*]+)\\*\\*', 'g'), '<strong>$1</strong>');
                    parsed = parsed.replace(new RegExp('\\*([^*]+)\\*', 'g'), '<em>$1</em>');
                    parsed = parsed.replace(/`([^`]+)`/g, '<code>$1</code>');
                    parsed = parsed.replace(/\[([^\]]+)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
                    output.push('<p>' + parsed + '</p>');
                }
            }

            if (inCodeBlock && codeBuffer.length > 0) {
                output.push('<pre><code>' + codeBuffer.join('\n') + '</code></pre>');
            }
            if (inList) {
                output.push('</ul>');
            }

            return output.join('');
        }

        renderInstantClientPreview() {
            if (!this.previewSurface || !this.textarea) return;
            const text = this.textarea.value.trim();
            if (text === '') {
                this.setSurfaceContent(`
                    <div class="rich-editor-preview-placeholder">
                        <i class="fa-solid fa-eye-slash"></i>
                        <span>${this.labels.empty}</span>
                    </div>`);
                return;
            }
            const clientHtml = this.renderClientMarkdown(this.textarea.value);
            if (clientHtml) {
                this.setSurfaceContent(clientHtml);
            }
        }

        fetchPreview() {
            if (!this.previewSurface || !this.textarea) return;

            const text = this.textarea.value.trim();
            if (text === '') {
                this.setSurfaceContent(`
                    <div class="rich-editor-preview-placeholder">
                        <i class="fa-solid fa-eye-slash"></i>
                        <span>${this.labels.empty}</span>
                    </div>`);
                this.setPreviewStatus('empty');
                return;
            }

            if (this.previewAbortController) {
                this.previewAbortController.abort();
            }
            this.previewAbortController = new AbortController();

            this.setPreviewStatus('updating');

            const csrf = document.querySelector('input[name="_token"]') || document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrf ? (csrf.value || csrf.getAttribute('content')) : '';

            fetch(this.previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    content: this.textarea.value,
                    content_format: 'markdown_v1',
                }),
                signal: this.previewAbortController.signal,
            })
            .then(res => {
                if (!res.ok) throw new Error('Preview error');
                return res.json();
            })
            .then(data => {
                const html = (data && (data.data?.html || data.html)) || '';
                if (html) {
                    this.lastSuccessfulHtml = html;
                    this.setSurfaceContent(html);
                } else if (!this.lastSuccessfulHtml) {
                    this.renderInstantClientPreview();
                }
                this.setPreviewStatus('ready');
                if (window.SpoilerPlugin && typeof window.SpoilerPlugin.initViewer === 'function') {
                    window.SpoilerPlugin.initViewer(this.previewSurface);
                }
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                this.setPreviewStatus('error');
                if (!this.lastSuccessfulHtml) {
                    this.renderInstantClientPreview();
                }
            });
        }

        setPreviewStatus(status) {
            if (!this.statusBadge) return;
            this.statusBadge.dataset.previewStatus = status;

            let label = this.labels.ready;
            if (status === 'updating') {
                label = this.labels.updating;
            } else if (status === 'empty') {
                label = this.labels.empty;
            } else if (status === 'error') {
                label = this.labels.error;
            }

            if (this.statusIndicator) {
                this.statusIndicator.dataset.status = status;
                this.statusIndicator.className = `rich-editor-indicator rich-editor-indicator--${status}`;
            }

            if (this.statusTextEl) {
                this.statusTextEl.textContent = label;
            }
        }

        getWordCount() {
            const text = this.textarea ? this.textarea.value : '';
            return text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
        }

        updateCounters() {
            const text = this.textarea ? this.textarea.value : '';
            const words = this.getWordCount();
            const chars = text.length;

            const wordsEl = this.container.querySelector('[data-count-words]');
            const charsEl = this.container.querySelector('[data-count-chars]');

            if (wordsEl) {
                wordsEl.dataset.countWords = String(words);
                const suffix = wordsEl.textContent.replace(/^[0-9]+/, '').trim();
                wordsEl.textContent = `${words} ${suffix || 'words'}`;
            }

            if (charsEl) {
                charsEl.dataset.countChars = String(chars);
                const suffix = charsEl.textContent.replace(/^[0-9]+/, '').trim();
                charsEl.textContent = `${chars} ${suffix || 'characters'}`;
            }
        }
    }

    function initAllEditors(root) {
        const scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('[data-rich-editor="true"]').forEach(el => {
            if (el._richEditorInstance) {
                return;
            }
            new RichEditorInstance(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initAllEditors(document));
    } else {
        initAllEditors(document);
    }

    document.addEventListener('htmx:after:swap', (e) => {
        initAllEditors((e.detail?.ctx?.target ?? e.target) || document);
    });

    document.addEventListener('htmx:after:settle', (e) => {
        initAllEditors((e.detail?.ctx?.target ?? e.target) || document);
    });

    window.RichEditorInstance = RichEditorInstance;
    window.initRichEditors = initAllEditors;
})();
