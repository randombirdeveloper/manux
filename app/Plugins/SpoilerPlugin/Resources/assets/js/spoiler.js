(function(window, document) {
    'use strict';

    if (!document) return;

    function initSpoilerViewer(root) {
        root = root || document;

        const blurWidgets = root.querySelectorAll ? root.querySelectorAll('.spoiler-widget--blur:not([data-spoiler-bound])') : [];
        blurWidgets.forEach(function(widget) {
            widget.setAttribute('data-spoiler-bound', 'true');

            widget.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const isRevealed = widget.classList.toggle('is-revealed');
                widget.setAttribute('aria-expanded', isRevealed ? 'true' : 'false');
            });

            widget.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    e.stopPropagation();
                    const isRevealed = widget.classList.toggle('is-revealed');
                    widget.setAttribute('aria-expanded', isRevealed ? 'true' : 'false');
                }
            });
        });
    }

    function getSelectedTextInEditor(editorVisual) {
        const selection = window.getSelection();
        if (!selection || selection.rangeCount === 0) {
            return '';
        }
        const range = selection.getRangeAt(0);
        if (editorVisual && editorVisual.contains(range.commonAncestorContainer)) {
            return selection.toString().trim();
        }
        return '';
    }

    function wrapSelectionWithSpoiler(type, customTitle) {
        const form = document.querySelector('#threadForm') || document.querySelector('#threadEditForm');
        const editorVisual = form ? form.querySelector('#editorVisual') : document.querySelector('#editorVisual');
        const inputContent = form ? form.querySelector('#inputContent') : document.querySelector('#inputContent');

        let selected = getSelectedTextInEditor(editorVisual);
        if (!selected && inputContent && document.activeElement === inputContent) {
            const start = inputContent.selectionStart;
            const end = inputContent.selectionEnd;
            selected = inputContent.value.substring(start, end).trim();
        }

        const placeholder = selected || (window._spoilerI18n?.defaultText || 'Spoiler');
        let tag = '';

        if (type === 'blur') {
            tag = '[spoiler type="blur"]' + placeholder + '[/spoiler]';
        } else {
            const titleAttr = customTitle && customTitle.trim() !== '' ? ' title="' + customTitle.trim().replace(/"/g, '') + '"' : '';
            tag = '[spoiler' + titleAttr + ']' + placeholder + '[/spoiler]';
        }

        if (editorVisual) {
            editorVisual.focus();
            document.execCommand('insertText', false, tag);
            editorVisual.dispatchEvent(new Event('input', { bubbles: true }));
        } else if (inputContent) {
            const start = inputContent.selectionStart;
            const end = inputContent.selectionEnd;
            const val = inputContent.value;
            inputContent.value = val.substring(0, start) + tag + val.substring(end);
            inputContent.focus();
            inputContent.selectionStart = start + tag.length;
            inputContent.selectionEnd = start + tag.length;
            inputContent.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    function openSpoilerDialog() {
        const modalBackdrop = document.createElement('div');
        modalBackdrop.className = 'spoiler-modal-backdrop';

        const i18n = window._spoilerI18n || {
            modalTitle: 'Spoiler',
            typeCollapse: 'Collapse',
            typeBlur: 'Blur',
            typeCollapseDesc: 'Expandable card',
            typeBlurDesc: 'Blurred text',
            titlePlaceholder: 'Title',
            insertBtn: 'Insert',
            cancelBtn: 'Cancel'
        };

        modalBackdrop.innerHTML = '<div class="spoiler-modal">'
            + '<div class="spoiler-modal__header">'
            + '<h3 class="spoiler-modal__title"><i class="fa-solid fa-eye-slash text-indigo-400"></i> ' + i18n.modalTitle + '</h3>'
            + '<button type="button" class="spoiler-modal__close" aria-label="' + i18n.cancelBtn + '"><i class="fa-solid fa-xmark"></i></button>'
            + '</div>'
            + '<div class="spoiler-modal__body">'
            + '<label class="spoiler-option-card is-selected" data-type="collapse">'
            + '<input type="radio" name="spoiler_type" value="collapse" checked />'
            + '<div class="spoiler-option-info">'
            + '<h4><i class="fa-solid fa-chevron-down mr-1 text-indigo-400"></i> ' + i18n.typeCollapse + '</h4>'
            + '<p>' + i18n.typeCollapseDesc + '</p>'
            + '</div>'
            + '</label>'
            + '<div class="spoiler-title-wrap" id="spoilerTitleWrap">'
            + '<input type="text" id="spoilerTitleInput" class="w-full bg-slate-900/60 border border-slate-700/60 rounded-lg px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500" placeholder="' + i18n.titlePlaceholder + '" />'
            + '</div>'
            + '<label class="spoiler-option-card" data-type="blur">'
            + '<input type="radio" name="spoiler_type" value="blur" />'
            + '<div class="spoiler-option-info">'
            + '<h4><i class="fa-solid fa-eye mr-1 text-emerald-400"></i> ' + i18n.typeBlur + '</h4>'
            + '<p>' + i18n.typeBlurDesc + '</p>'
            + '</div>'
            + '</label>'
            + '</div>'
            + '<div class="spoiler-modal__footer">'
            + '<button type="button" class="btn btn-xs btn-ghost btn-cancel-spoiler">' + i18n.cancelBtn + '</button>'
            + '<button type="button" class="btn btn-xs btn-primary btn-confirm-spoiler">' + i18n.insertBtn + '</button>'
            + '</div>'
            + '</div>';

        document.body.appendChild(modalBackdrop);

        const titleInput = modalBackdrop.querySelector('#spoilerTitleInput');
        const titleWrap = modalBackdrop.querySelector('#spoilerTitleWrap');
        const optionCards = modalBackdrop.querySelectorAll('.spoiler-option-card');
        const btnClose = modalBackdrop.querySelector('.spoiler-modal__close');
        const btnCancel = modalBackdrop.querySelector('.btn-cancel-spoiler');
        const btnConfirm = modalBackdrop.querySelector('.btn-confirm-spoiler');

        function closeModal() {
            if (modalBackdrop.parentNode) {
                modalBackdrop.parentNode.removeChild(modalBackdrop);
            }
        }

        optionCards.forEach(function(card) {
            card.addEventListener('click', function() {
                optionCards.forEach(function(c) { c.classList.remove('is-selected'); });
                card.classList.add('is-selected');
                const radio = card.querySelector('input[type="radio"]');
                if (radio) radio.checked = true;
                if (card.getAttribute('data-type') === 'blur') {
                    if (titleWrap) titleWrap.style.display = 'none';
                } else {
                    if (titleWrap) titleWrap.style.display = 'block';
                }
            });
        });

        btnClose.addEventListener('click', closeModal);
        btnCancel.addEventListener('click', closeModal);

        btnConfirm.addEventListener('click', function() {
            const selectedRadio = modalBackdrop.querySelector('input[name="spoiler_type"]:checked');
            const type = selectedRadio ? selectedRadio.value : 'collapse';
            const title = titleInput ? titleInput.value.trim() : '';
            wrapSelectionWithSpoiler(type, title);
            closeModal();
        });

        modalBackdrop.addEventListener('click', function(e) {
            if (e.target === modalBackdrop) {
                closeModal();
            }
        });

        if (titleInput) {
            titleInput.focus();
        }
    }

    function initSpoilerEditor(root) {
        root = root || document;
        const btn = root.querySelector('#btnInsertSpoiler');
        if (btn && !btn.hasAttribute('data-spoiler-bound')) {
            btn.setAttribute('data-spoiler-bound', 'true');
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                openSpoilerDialog();
            });
        }
    }

    window.SpoilerPlugin = {
        initViewer: initSpoilerViewer,
        initEditor: initSpoilerEditor,
        openDialog: openSpoilerDialog
    };

    document.addEventListener('DOMContentLoaded', function() {
        initSpoilerViewer(document);
        initSpoilerEditor(document);
    });

    document.addEventListener('htmx:after:swap', function(e) {
        initSpoilerViewer((e.detail?.ctx?.target ?? e.target) || document);
        initSpoilerEditor((e.detail?.ctx?.target ?? e.target) || document);
    });
})(window, document);
