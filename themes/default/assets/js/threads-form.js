(function(window, document) {
    'use strict';

    if (!document) return;

    const isSafeEditorUrl = (value, allowDataImage) => window.AdminUtils?.isSafeEditorUrl(value, allowDataImage) ?? false;
    const sanitizeEditorMarkup = (markup) => window.AdminUtils?.sanitizeEditorMarkup(markup) ?? String(markup || '');

    function initThreadsForm(root) {
        root = root || document;
        const form = root.querySelector ? (root.querySelector('#threadForm') || root.querySelector('#threadEditForm')) : null;
        if (!form) return;

        if (form.dataset.composerInitialized === 'true') {
            return;
        }
        form.dataset.composerInitialized = 'true';

        const inputTitle = form.querySelector('#inputTitle');
        const selectCategory = form.querySelector('#selectCategory');
        const selectPrefix = form.querySelector('#selectPrefix');
        const togglePinned = form.querySelector('#togglePinned');
        const toggleLocked = form.querySelector('#toggleLocked');
        const toggleAdult = form.querySelector('#toggleAdult');
        const editorVisual = form.querySelector('#editorVisual');
        const inputContent = form.querySelector('#inputContent');

        const composerRoot = form.closest('.thread-composer') || document;
        const previewPanel = composerRoot.querySelector('#threadPreviewPanel');
        const btnTogglePreview = form.querySelector('#btnTogglePreview');

        const previewTitle = composerRoot.querySelector('#previewTitle');
        const previewCategoryText = composerRoot.querySelector('#previewCategoryText');
        const previewPrefixBadge = composerRoot.querySelector('#previewPrefixBadge');
        const previewPrefixText = composerRoot.querySelector('#previewPrefixText');
        const previewPinnedBadge = composerRoot.querySelector('#previewPinnedBadge');
        const previewLockedBadge = composerRoot.querySelector('#previewLockedBadge');
        const previewAdultBadge = composerRoot.querySelector('#previewAdultBadge');
        const previewContent = composerRoot.querySelector('#previewContent');

        let isCodeMode = false;
        let isPreviewOpen = previewPanel ? !previewPanel.classList.contains('hidden') : false;

        function isPreviewActive() {
            if (!previewPanel) return false;
            return isPreviewOpen && !previewPanel.classList.contains('hidden');
        }

        function updateTitle() {
            if (!inputTitle || !previewTitle) return;
            const val = inputTitle.value.trim();
            previewTitle.textContent = val !== '' ? val : '...';
        }

        function updateCategory() {
            if (!selectCategory || !previewCategoryText) return;
            if (selectCategory.options.length > 0 && selectCategory.selectedIndex >= 0) {
                const selectedOption = selectCategory.options[selectCategory.selectedIndex];
                previewCategoryText.textContent = selectedOption && selectedOption.value !== ''
                    ? selectedOption.text.trim()
                    : '...';
            }
        }

        function updatePrefix() {
            if (!selectPrefix || !previewPrefixText || !previewPrefixBadge) return;
            if (selectPrefix.value !== '') {
                const selectedText = selectPrefix.options[selectPrefix.selectedIndex].text.trim();
                previewPrefixText.textContent = selectedText;
                previewPrefixBadge.classList.remove('hidden');
            } else {
                previewPrefixBadge.classList.add('hidden');
            }
        }

        function updateBadges() {
            if (togglePinned && previewPinnedBadge) {
                if (togglePinned.checked) {
                    previewPinnedBadge.classList.remove('hidden');
                } else {
                    previewPinnedBadge.classList.add('hidden');
                }
            }
            if (toggleLocked && previewLockedBadge) {
                if (toggleLocked.checked) {
                    previewLockedBadge.classList.remove('hidden');
                } else {
                    previewLockedBadge.classList.add('hidden');
                }
            }
            if (toggleAdult && previewAdultBadge) {
                if (toggleAdult.checked) {
                    previewAdultBadge.classList.remove('hidden');
                } else {
                    previewAdultBadge.classList.add('hidden');
                }
            }
        }

        function transformSpoilersForPreview(html) {
            if (!html || html.indexOf('[spoiler') === -1) return html;
            return html.replace(/\[spoiler(?:\s+([^\]]+))?\]([\s\S]*?)\[\/spoiler\]/gi, function(match, attrs, inner) {
                if (attrs && attrs.toLowerCase().indexOf('blur') !== -1) {
                    return '<span class="spoiler-widget spoiler-widget--blur" data-spoiler="blur"><span class="spoiler-widget__blur-content">' + inner + '</span><span class="spoiler-widget__blur-badge"><i class="fa-solid fa-eye mr-1"></i>Spoiler</span></span>';
                }
                var title = 'Spoiler';
                if (attrs) {
                    var titleMatch = attrs.match(/title="([^"]+)"/i);
                    if (titleMatch) title = titleMatch[1];
                }
                return '<details class="spoiler-widget spoiler-widget--collapse" data-spoiler="collapse"><summary class="spoiler-widget__summary"><span class="spoiler-widget__icon-wrap"><i class="fa-solid fa-eye-slash spoiler-widget__icon"></i></span><span class="spoiler-widget__title">' + title + '</span><i class="fa-solid fa-chevron-down spoiler-widget__arrow"></i></summary><div class="spoiler-widget__body">' + inner + '</div></details>';
            });
        }

        function renderEditorPreview(markup) {
            if (!previewContent) return;
            if (!markup || markup.trim() === '') {
                previewContent.textContent = '...';
                return;
            }
            const processedMarkup = transformSpoilersForPreview(markup);
            const previewDocument = new DOMParser().parseFromString(processedMarkup, 'text/html');
            previewContent.replaceChildren(...Array.from(previewDocument.body.childNodes).map(node => document.importNode(node, true)));
            if (window.SpoilerPlugin && typeof window.SpoilerPlugin.initViewer === 'function') {
                window.SpoilerPlugin.initViewer(previewContent);
            }
        }

        function syncContentToTextarea() {
            if (!editorVisual || !inputContent) return '';
            let contentValue = '';
            if (!isCodeMode) {
                contentValue = sanitizeEditorMarkup(editorVisual.innerHTML);
            } else {
                contentValue = editorVisual.textContent || '';
            }
            inputContent.value = contentValue;
            return contentValue;
        }

        function refreshPreview() {
            if (!isPreviewActive()) return;
            updateTitle();
            updateCategory();
            updatePrefix();
            updateBadges();
            const currentMarkup = syncContentToTextarea();
            if (!isCodeMode) {
                renderEditorPreview(currentMarkup);
            } else {
                if (previewContent) {
                    previewContent.textContent = currentMarkup.trim() !== '' ? currentMarkup : '...';
                }
            }
        }

        if (btnTogglePreview && previewPanel) {
            btnTogglePreview.addEventListener('click', function(e) {
                e.preventDefault();
                isPreviewOpen = !isPreviewOpen;
                if (isPreviewOpen) {
                    previewPanel.classList.remove('hidden');
                    previewPanel.setAttribute('aria-hidden', 'false');
                    btnTogglePreview.setAttribute('aria-expanded', 'true');
                    refreshPreview();
                } else {
                    previewPanel.classList.add('hidden');
                    previewPanel.setAttribute('aria-hidden', 'true');
                    btnTogglePreview.setAttribute('aria-expanded', 'false');
                }
            });
        }

        if (inputTitle) {
            inputTitle.addEventListener('input', function() {
                if (isPreviewActive()) updateTitle();
            });
        }

        if (selectCategory) {
            selectCategory.addEventListener('change', function() {
                if (isPreviewActive()) updateCategory();
            });
        }

        if (selectPrefix) {
            selectPrefix.addEventListener('change', function() {
                if (isPreviewActive()) updatePrefix();
            });
        }

        if (togglePinned) {
            togglePinned.addEventListener('change', function() {
                if (isPreviewActive()) updateBadges();
            });
        }

        if (toggleLocked) {
            toggleLocked.addEventListener('change', function() {
                if (isPreviewActive()) updateBadges();
            });
        }
        if (toggleAdult) {
            toggleAdult.addEventListener('change', function() {
                if (isPreviewActive()) updateBadges();
            });
        }

        let inputDebounceTimer = null;
        if (editorVisual) {
            editorVisual.addEventListener('input', function() {
                clearTimeout(inputDebounceTimer);
                inputDebounceTimer = setTimeout(function() {
                    const markup = syncContentToTextarea();
                    if (isPreviewActive()) {
                        if (!isCodeMode) {
                            renderEditorPreview(markup);
                        } else if (previewContent) {
                            previewContent.textContent = markup.trim() !== '' ? markup : '...';
                        }
                    }
                }, 150);
            });
        }

        form.querySelectorAll('.wysiwyg-btn[data-cmd]').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const cmd = this.getAttribute('data-cmd');
                const val = this.getAttribute('data-val') || null;
                document.execCommand(cmd, false, val);
                const markup = syncContentToTextarea();
                if (isPreviewActive()) {
                    renderEditorPreview(markup);
                }
            });
        });

        const btnInsertLink = form.querySelector('#btnInsertLink');
        if (btnInsertLink) {
            btnInsertLink.addEventListener('click', function() {
                const linkTitle = btnInsertLink.getAttribute('title') || btnInsertLink.getAttribute('aria-label') || '';
                const swal = window.AppNotify?.getSwal(false) || (typeof Swal !== 'undefined' ? Swal : null);
                if (swal) {
                    swal.fire({
                        title: linkTitle,
                        input: 'url',
                        inputPlaceholder: 'https://',
                        showCancelButton: true
                    }).then(result => {
                        if (result.isConfirmed && result.value) {
                            document.execCommand('createLink', false, result.value);
                            const markup = syncContentToTextarea();
                            if (isPreviewActive()) renderEditorPreview(markup);
                        }
                    });
                }
            });
        }

        const btnInsertImage = form.querySelector('#btnInsertImage');
        if (btnInsertImage) {
            btnInsertImage.addEventListener('click', function() {
                const imgTitle = btnInsertImage.getAttribute('title') || btnInsertImage.getAttribute('aria-label') || '';
                const swal = window.AppNotify?.getSwal(false) || (typeof Swal !== 'undefined' ? Swal : null);
                if (swal) {
                    swal.fire({
                        title: imgTitle,
                        input: 'url',
                        inputPlaceholder: 'https://',
                        showCancelButton: true
                    }).then(result => {
                        if (result.isConfirmed && result.value) {
                            document.execCommand('insertImage', false, result.value);
                            const markup = syncContentToTextarea();
                            if (isPreviewActive()) renderEditorPreview(markup);
                        }
                    });
                }
            });
        }

        const btnInsertEmoji = form.querySelector('#btnInsertEmoji');
        if (btnInsertEmoji) {
            btnInsertEmoji.addEventListener('click', function() {
                const emojis = ['😊', '🚀', '💡', '🔥', '👍', '🎉', '💻', '⚡'];
                const chosen = emojis[Math.floor(Math.random() * emojis.length)];
                document.execCommand('insertText', false, chosen);
                const markup = syncContentToTextarea();
                if (isPreviewActive()) renderEditorPreview(markup);
            });
        }

        const btnToggleCode = form.querySelector('#btnToggleCode');
        if (btnToggleCode && editorVisual) {
            btnToggleCode.addEventListener('click', function() {
                if (!isCodeMode) {
                    editorVisual.textContent = editorVisual.innerHTML;
                    isCodeMode = true;
                    this.classList.add('bg-brand-600', 'text-white');
                } else {
                    const markup = sanitizeEditorMarkup(editorVisual.textContent);
                    const editorDocument = new DOMParser().parseFromString(markup, 'text/html');
                    editorVisual.replaceChildren(...Array.from(editorDocument.body.childNodes).map(node => document.importNode(node, true)));
                    isCodeMode = false;
                    this.classList.remove('bg-brand-600', 'text-white');
                }
                const currentContent = syncContentToTextarea();
                if (isPreviewActive()) {
                    if (!isCodeMode) renderEditorPreview(currentContent);
                    else if (previewContent) previewContent.textContent = currentContent;
                }
            });
        }

        form.addEventListener('submit', function() {
            syncContentToTextarea();
        });

        syncContentToTextarea();
    }

    window.initThreadsForm = initThreadsForm;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initThreadsForm(document);
        });
    } else {
        initThreadsForm(document);
    }

    document.addEventListener('htmx:load', function(e) {
        initThreadsForm(e.detail?.elt || document);
    });
    document.addEventListener('htmx:afterSwap', function(e) {
        initThreadsForm(e.detail?.target || document);
    });

})(typeof window !== 'undefined' ? window : this, typeof document !== 'undefined' ? document : null);
