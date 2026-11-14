(function(window, document) {
    'use strict';

    if (!document) return;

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
        const inputContent = form.querySelector('#inputContent') || form.querySelector('textarea[name="content"]');
        const hasRichEditor = !!form.querySelector('[data-rich-editor="true"]');
        const editableSurface = !hasRichEditor ? form.querySelector('[contenteditable="true"]') : null;
        let editableDebounceTimer = null;

        if (editableSurface && inputContent && !inputContent.value.trim()) {
            inputContent.value = sanitizeEditorMarkup(editableSurface.innerHTML);
        }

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

        function updateOptionCards() {
            if (togglePinned) {
                const label = togglePinned.closest('.thread-composer__checkbox-label');
                if (label) label.classList.toggle('is-pinned-checked', togglePinned.checked);
            }
            if (toggleLocked) {
                const label = toggleLocked.closest('.thread-composer__checkbox-label');
                if (label) label.classList.toggle('is-locked-checked', toggleLocked.checked);
            }
            if (toggleAdult) {
                const label = toggleAdult.closest('.thread-composer__checkbox-label');
                if (label) label.classList.toggle('is-adult-checked', toggleAdult.checked);
            }
        }

        function updateBadges() {
            if (togglePinned && previewPinnedBadge) {
                previewPinnedBadge.classList.toggle('hidden', !togglePinned.checked);
            }
            if (toggleLocked && previewLockedBadge) {
                previewLockedBadge.classList.toggle('hidden', !toggleLocked.checked);
            }
            if (toggleAdult && previewAdultBadge) {
                previewAdultBadge.classList.toggle('hidden', !toggleAdult.checked);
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
            const sanitized = sanitizeEditorMarkup(markup);
            const processedMarkup = transformSpoilersForPreview(sanitized);
            const previewDocument = new DOMParser().parseFromString(processedMarkup, 'text/html');
            previewContent.replaceChildren(...Array.from(previewDocument.body.childNodes).map(node => document.importNode(node, true)));
            if (window.SpoilerPlugin && typeof window.SpoilerPlugin.initViewer === 'function') {
                window.SpoilerPlugin.initViewer(previewContent);
            }
        }

        function syncPreviewContent() {
            if (!previewContent) return;
            const richContainer = form.querySelector('[data-rich-editor="true"]');
            const instance = richContainer?._richEditorInstance;
            if (instance && typeof instance.getPreviewHtml === 'function') {
                const html = instance.getPreviewHtml();
                if (html && !html.includes('rich-editor-preview-placeholder')) {
                    renderEditorPreview(html);
                    return;
                }
            }

            if (editableSurface) {
                const val = sanitizeEditorMarkup(editableSurface.innerHTML);
                renderEditorPreview(val !== '' ? val : '...');
                return;
            }

            const val = inputContent ? inputContent.value.trim() : '';
            renderEditorPreview(val !== '' ? val : '...');
        }

        function refreshPreview() {
            if (!isPreviewActive()) return;
            updateTitle();
            updateCategory();
            updatePrefix();
            updateBadges();
            syncPreviewContent();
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
                updateOptionCards();
                if (isPreviewActive()) updateBadges();
            });
        }

        if (toggleLocked) {
            toggleLocked.addEventListener('change', function() {
                updateOptionCards();
                if (isPreviewActive()) updateBadges();
            });
        }

        if (toggleAdult) {
            toggleAdult.addEventListener('change', function() {
                updateOptionCards();
                if (isPreviewActive()) updateBadges();
            });
        }

        if (inputContent) {
            inputContent.addEventListener('input', function() {
                if (isPreviewActive()) syncPreviewContent();
            });
        }

        if (editableSurface && inputContent) {
            editableSurface.addEventListener('input', function() {
                clearTimeout(editableDebounceTimer);
                editableDebounceTimer = setTimeout(function() {
                    inputContent.value = sanitizeEditorMarkup(editableSurface.innerHTML);
                    if (isPreviewActive()) {
                        syncPreviewContent();
                    }
                }, 150);
            });

            form.addEventListener('submit', function() {
                inputContent.value = sanitizeEditorMarkup(editableSurface.innerHTML);
            });
        }

        form.addEventListener('rich-editor:change', function(e) {
            if (isPreviewActive()) {
                syncPreviewContent();
            }
        });

        form.addEventListener('rich-editor:ready', function(e) {
            if (isPreviewActive()) {
                syncPreviewContent();
            }
        });

        updateOptionCards();

        if (isPreviewActive()) {
            refreshPreview();
        }
    }

    window.initThreadsForm = initThreadsForm;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initThreadsForm(document);
        });
    } else {
        initThreadsForm(document);
    }

    document.addEventListener('htmx:after:init', function(e) {
        initThreadsForm((e.detail?.ctx?.sourceElement ?? e.target) || document);
    });
    document.addEventListener('htmx:after:swap', function(e) {
        initThreadsForm((e.detail?.ctx?.target ?? e.target) || document);
    });

})(typeof window !== 'undefined' ? window : this, typeof document !== 'undefined' ? document : null);
