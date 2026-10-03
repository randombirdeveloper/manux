(() => {
    const configEl = document.getElementById('mail-template-config-data');
    const config = configEl ? JSON.parse(configEl.dataset.config || '{}') : (window.__MAIL_TEMPLATE_CONFIG__ || null);
    if (!config || !config.templateId) return;

    let currentLocale = config.currentLocale || 'tr';
    let layoutId = config.layoutId || 'minimal';
    let subjectTranslations = Object.assign({ tr: '', en: '', de: '' }, config.subjectTranslations || {});
    let preheaderTranslations = Object.assign({ tr: '', en: '', de: '' }, config.preheaderTranslations || {});
    let documents = Object.assign({ tr: [], en: [], de: [] }, config.documents || {});

    if (Array.isArray(config.documents) && config.documents.length > 0) {
        documents[currentLocale] = config.documents;
    }

    let selectedBlockIndex = null;
    let previewDebounceTimer = null;
    let currentAbortController = null;
    let previewSequence = 0;
    let lastRenderedHtml = '';
    let previewDevice = 'desktop';
    let previewFormat = 'html';

    const dom = {
        layoutSelect: document.getElementById('editor-layout-select'),
        subjectInput: document.getElementById('editor-subject-input'),
        preheaderInput: document.getElementById('editor-preheader-input'),
        canvasList: document.getElementById('canvas-blocks-list'),
        canvasCount: document.getElementById('canvas-block-count'),
        inspectorPanel: document.getElementById('inspector-panel'),
        inspectorEmpty: document.getElementById('inspector-empty'),
        inspectorForm: document.getElementById('inspector-form'),
        previewPanel: document.getElementById('preview-panel'),
        previewIframe: document.getElementById('preview-iframe'),
        previewPlainText: document.getElementById('preview-plain-text'),
        tabInspectorBtn: document.getElementById('tab-inspector-btn'),
        tabPreviewBtn: document.getElementById('tab-preview-btn'),
        deviceDesktopBtn: document.getElementById('preview-device-desktop'),
        deviceMobileBtn: document.getElementById('preview-device-mobile'),
        modeHtmlBtn: document.getElementById('preview-mode-html'),
        modePlainBtn: document.getElementById('preview-mode-plain'),
        btnSaveDraft: document.getElementById('btn-save-draft'),
        btnPublish: document.getElementById('btn-publish'),
        btnTestSend: document.getElementById('btn-test-send'),
    };

    function init() {
        dom.layoutSelect.value = layoutId;
        dom.subjectInput.value = subjectTranslations[currentLocale] || '';
        dom.preheaderInput.value = preheaderTranslations[currentLocale] || '';

        bindEvents();
        renderCanvas();
        schedulePreview(0);
    }

    function bindEvents() {
        dom.layoutSelect.addEventListener('change', () => {
            layoutId = dom.layoutSelect.value;
            schedulePreview(100);
        });

        dom.subjectInput.addEventListener('input', () => {
            subjectTranslations[currentLocale] = dom.subjectInput.value;
            schedulePreview(300);
        });

        dom.preheaderInput.addEventListener('input', () => {
            preheaderTranslations[currentLocale] = dom.preheaderInput.value;
            schedulePreview(300);
        });

        document.querySelectorAll('.locale-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const newLoc = btn.getAttribute('data-locale');
                switchLocale(newLoc);
            });
        });

        document.querySelectorAll('.btn-add-block, .mail-palette-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const type = item.getAttribute('data-block-type') || item.getAttribute('data-type');
                if (type) {
                    addBlock(type);
                }
            });
        });

        dom.tabInspectorBtn.addEventListener('click', () => switchRightTab('inspector'));
        dom.tabPreviewBtn.addEventListener('click', () => switchRightTab('preview'));

        dom.deviceDesktopBtn.addEventListener('click', () => setPreviewDevice('desktop'));
        dom.deviceMobileBtn.addEventListener('click', () => setPreviewDevice('mobile'));

        dom.modeHtmlBtn.addEventListener('click', () => setPreviewFormat('html'));
        dom.modePlainBtn.addEventListener('click', () => setPreviewFormat('plain'));

        dom.btnSaveDraft.addEventListener('click', saveDraft);
        dom.btnPublish.addEventListener('click', publishDraft);
        dom.btnTestSend.addEventListener('click', openTestSendModal);
    }

    function switchLocale(newLocale) {
        currentLocale = newLocale;
        document.querySelectorAll('.locale-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-locale') === newLocale);
            btn.style.background = btn.getAttribute('data-locale') === newLocale ? 'var(--color-surface)' : 'transparent';
        });

        dom.subjectInput.value = subjectTranslations[currentLocale] || '';
        dom.preheaderInput.value = preheaderTranslations[currentLocale] || '';
        selectedBlockIndex = null;

        renderCanvas();
        renderInspector();
        schedulePreview(100);
    }

    function switchRightTab(tab) {
        if (tab === 'inspector') {
            dom.tabInspectorBtn.classList.add('active');
            dom.tabInspectorBtn.style.borderBottom = '2px solid var(--color-primary)';
            dom.tabPreviewBtn.classList.remove('active');
            dom.tabPreviewBtn.style.borderBottom = '0';
            dom.inspectorPanel.style.display = 'block';
            dom.previewPanel.style.display = 'none';
        } else {
            dom.tabPreviewBtn.classList.add('active');
            dom.tabPreviewBtn.style.borderBottom = '2px solid var(--color-primary)';
            dom.tabInspectorBtn.classList.remove('active');
            dom.tabInspectorBtn.style.borderBottom = '0';
            dom.inspectorPanel.style.display = 'none';
            dom.previewPanel.style.display = 'flex';
            schedulePreview(0);
        }
    }

    function setPreviewDevice(device) {
        previewDevice = device;
        dom.previewIframe.style.maxWidth = device === 'mobile' ? '375px' : '600px';
    }

    function setPreviewFormat(format) {
        previewFormat = format;
        if (format === 'html') {
            dom.previewIframe.style.display = 'block';
            dom.previewPlainText.style.display = 'none';
        } else {
            dom.previewIframe.style.display = 'none';
            dom.previewPlainText.style.display = 'block';
        }
    }

    function getCurrentDoc() {
        if (!Array.isArray(documents[currentLocale])) {
            documents[currentLocale] = [];
        }
        return documents[currentLocale];
    }

    function addBlock(type) {
        const catalogInfo = config.blocksCatalog[type];
        if (!catalogInfo) return;

        const doc = getCurrentDoc();
        const newBlock = {
            id: 'block_' + type + '_' + Date.now(),
            type: type,
            props: JSON.parse(JSON.stringify(catalogInfo.default_props || {})),
        };

        doc.push(newBlock);
        selectedBlockIndex = doc.length - 1;

        renderCanvas();
        renderInspector();
        switchRightTab('inspector');
        schedulePreview(150);
    }

    function deleteBlock(index) {
        const doc = getCurrentDoc();
        doc.splice(index, 1);
        if (selectedBlockIndex === index) {
            selectedBlockIndex = null;
        } else if (selectedBlockIndex > index) {
            selectedBlockIndex--;
        }

        renderCanvas();
        renderInspector();
        schedulePreview(150);
    }

    function duplicateBlock(index) {
        const doc = getCurrentDoc();
        const original = doc[index];
        if (!original) return;

        const clone = {
            id: 'block_' + original.type + '_' + Date.now(),
            type: original.type,
            props: JSON.parse(JSON.stringify(original.props || {})),
        };

        doc.splice(index + 1, 0, clone);
        selectedBlockIndex = index + 1;

        renderCanvas();
        renderInspector();
        schedulePreview(150);
    }

    function moveBlock(from, to) {
        const doc = getCurrentDoc();
        if (to < 0 || to >= doc.length) return;

        const item = doc.splice(from, 1)[0];
        doc.splice(to, 0, item);

        if (selectedBlockIndex === from) {
            selectedBlockIndex = to;
        }

        renderCanvas();
        renderInspector();
        schedulePreview(150);
    }

    function renderCanvas() {
        const doc = getCurrentDoc();
        dom.canvasCount.textContent = doc.length + ' blok';
        dom.canvasList.innerHTML = '';

        if (doc.length === 0) {
            const emptyEl = document.createElement('div');
            emptyEl.style.cssText = 'text-align: center; padding: 48px 16px; color: var(--color-text-muted); border: 2px dashed var(--color-border); border-radius: 8px; font-size: 13px;';
            emptyEl.innerHTML = `<i class="fa-solid fa-layer-group" style="font-size: 28px; margin-bottom: 8px; display: block; opacity: 0.4;"></i>${config.translations.emptyCanvas}`;
            dom.canvasList.appendChild(emptyEl);
            return;
        }

        doc.forEach((block, index) => {
            const catalog = config.blocksCatalog[block.type] || { label: block.type, icon: 'fa-cube' };
            const isSelected = selectedBlockIndex === index;

            const blockCard = document.createElement('div');
            blockCard.className = 'mail-canvas-block' + (isSelected ? ' is-selected' : '');
            blockCard.style.cssText = `display: flex; align-items: center; justify-content: space-between; background: ${isSelected ? 'var(--color-surface-elevated)' : 'var(--color-surface)'}; border: 1px solid ${isSelected ? 'var(--color-primary)' : 'var(--color-border)'}; border-radius: 6px; padding: 10px 14px; cursor: pointer; transition: all 0.15s ease;`;

            const previewSummary = getBlockSummaryText(block);

            blockCard.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0;">
                    <i class="fa-solid fa-grip-vertical" style="color: var(--color-text-muted); opacity: 0.5; cursor: grab;"></i>
                    <i class="fa-solid ${catalog.icon}" style="color: var(--color-primary); width: 16px; text-align: center;"></i>
                    <div style="min-width: 0; flex: 1;">
                        <div style="font-size: 13px; font-weight: 600;">${catalog.label}</div>
                        <div style="font-size: 11px; color: var(--color-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${previewSummary}</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 4px;" onclick="event.stopPropagation();">
                    <button type="button" class="btn-block-up" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" ${index === 0 ? 'disabled style="opacity:0.3;"' : ''} title="${config.translations.moveUp}">
                        <i class="fa-solid fa-chevron-up"></i>
                    </button>
                    <button type="button" class="btn-block-down" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" ${index === doc.length - 1 ? 'disabled style="opacity:0.3;"' : ''} title="${config.translations.moveDown}">
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <button type="button" class="btn-block-dup" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" title="${config.translations.duplicate}">
                        <i class="fa-solid fa-copy"></i>
                    </button>
                    <button type="button" class="btn-block-del" style="background: transparent; border: 0; color: var(--color-danger, #EF4444); cursor: pointer; padding: 4px;" title="${config.translations.delete}">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            `;

            blockCard.addEventListener('click', () => {
                selectedBlockIndex = index;
                renderCanvas();
                renderInspector();
                switchRightTab('inspector');
            });

            blockCard.querySelector('.btn-block-up').addEventListener('click', () => moveBlock(index, index - 1));
            blockCard.querySelector('.btn-block-down').addEventListener('click', () => moveBlock(index, index + 1));
            blockCard.querySelector('.btn-block-dup').addEventListener('click', () => duplicateBlock(index));
            blockCard.querySelector('.btn-block-del').addEventListener('click', () => deleteBlock(index));

            dom.canvasList.appendChild(blockCard);
        });
    }

    function getBlockSummaryText(block) {
        const props = block.props || {};
        if (block.type === 'heading') return props.text || '';
        if (block.type === 'rich_text') return (props.content || '').replace(/<[^>]*>/g, '').substring(0, 45);
        if (block.type === 'button') return props.text || '';
        if (block.type === 'image') return props.url || '';
        if (block.type === 'divider') return (props.style || 'solid') + ' divider';
        if (block.type === 'spacer') return (props.height || 24) + 'px spacer';
        if (block.type === 'content_list') return (props.items || []).length + ' maddeli liste';
        return '';
    }

    function renderInspector() {
        const doc = getCurrentDoc();
        if (selectedBlockIndex === null || !doc[selectedBlockIndex]) {
            dom.inspectorEmpty.style.display = 'block';
            dom.inspectorForm.style.display = 'none';
            dom.inspectorForm.innerHTML = '';
            return;
        }

        const block = doc[selectedBlockIndex];
        const catalog = config.blocksCatalog[block.type];
        if (!catalog) return;

        dom.inspectorEmpty.style.display = 'none';
        dom.inspectorForm.style.display = 'block';
        dom.inspectorForm.innerHTML = '';

        const titleHeader = document.createElement('div');
        titleHeader.style.cssText = 'display: flex; align-items: center; gap: 8px; margin-bottom: 16px; padding-bottom: 8px; border-bottom: 1px solid var(--color-border);';
        titleHeader.innerHTML = `<i class="fa-solid ${catalog.icon}" style="color: var(--color-primary);"></i> <strong style="font-size: 14px;">${catalog.label}</strong>`;
        dom.inspectorForm.appendChild(titleHeader);

        const schema = catalog.schema || {};
        Object.keys(schema).forEach(fieldKey => {
            const fieldDef = schema[fieldKey];
            const formGroup = document.createElement('div');
            formGroup.style.marginBottom = '14px';

            const label = document.createElement('label');
            label.className = 'admin-form-label';
            label.style.cssText = 'font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;';
            label.textContent = fieldDef.label || fieldKey;
            formGroup.appendChild(label);

            const currentValue = block.props[fieldKey] !== undefined ? block.props[fieldKey] : fieldDef.default;

            if (fieldDef.type === 'select' && fieldDef.options) {
                const select = document.createElement('select');
                select.className = 'admin-form-input';
                select.style.width = '100%';
                Object.keys(fieldDef.options).forEach(optKey => {
                    const opt = document.createElement('option');
                    opt.value = optKey;
                    opt.textContent = fieldDef.options[optKey];
                    if (optKey === currentValue) opt.selected = true;
                    select.appendChild(opt);
                });
                select.addEventListener('change', () => {
                    block.props[fieldKey] = select.value;
                    renderCanvas();
                    schedulePreview(200);
                });
                formGroup.appendChild(select);
            } else if (fieldDef.type === 'rich_text') {
                const textarea = document.createElement('textarea');
                textarea.className = 'admin-form-input';
                textarea.rows = 6;
                textarea.style.width = '100%';
                textarea.value = currentValue || '';
                textarea.addEventListener('input', () => {
                    block.props[fieldKey] = textarea.value;
                    renderCanvas();
                    schedulePreview(300);
                });
                formGroup.appendChild(textarea);
            } else if (fieldDef.type === 'repeater') {
                const repeaterContainer = document.createElement('div');
                repeaterContainer.style.cssText = 'display: flex; flex-direction: column; gap: 8px;';

                const items = Array.isArray(currentValue) ? currentValue : [];
                items.forEach((item, itemIdx) => {
                    const itemBox = document.createElement('div');
                    itemBox.style.cssText = 'background: var(--color-surface-elevated); border: 1px solid var(--color-border); border-radius: 6px; padding: 10px; position: relative;';

                    const itemDelBtn = document.createElement('button');
                    itemDelBtn.type = 'button';
                    itemDelBtn.style.cssText = 'position: absolute; top: 6px; right: 6px; background: transparent; border: 0; color: var(--color-danger, #EF4444); cursor: pointer;';
                    itemDelBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
                    itemDelBtn.addEventListener('click', () => {
                        items.splice(itemIdx, 1);
                        block.props[fieldKey] = items;
                        renderInspector();
                        renderCanvas();
                        schedulePreview(200);
                    });
                    itemBox.appendChild(itemDelBtn);

                    const titleInput = document.createElement('input');
                    titleInput.className = 'admin-form-input';
                    titleInput.placeholder = 'Başlık';
                    titleInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    titleInput.value = item.title || '';
                    titleInput.addEventListener('input', () => {
                        item.title = titleInput.value;
                        renderCanvas();
                        schedulePreview(300);
                    });
                    itemBox.appendChild(titleInput);

                    const descInput = document.createElement('input');
                    descInput.className = 'admin-form-input';
                    descInput.placeholder = 'Açıklama';
                    descInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    descInput.value = item.description || '';
                    descInput.addEventListener('input', () => {
                        item.description = descInput.value;
                        schedulePreview(300);
                    });
                    itemBox.appendChild(descInput);

                    const urlInput = document.createElement('input');
                    urlInput.className = 'admin-form-input';
                    urlInput.placeholder = 'Bağlantı URL';
                    urlInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    urlInput.value = item.url || '';
                    urlInput.addEventListener('input', () => {
                        item.url = urlInput.value;
                        schedulePreview(300);
                    });
                    itemBox.appendChild(urlInput);

                    const badgeInput = document.createElement('input');
                    badgeInput.className = 'admin-form-input';
                    badgeInput.placeholder = 'Etiket / Badge';
                    badgeInput.style.cssText = 'width: 100%; font-size: 12px;';
                    badgeInput.value = item.badge || '';
                    badgeInput.addEventListener('input', () => {
                        item.badge = badgeInput.value;
                        schedulePreview(300);
                    });
                    itemBox.appendChild(badgeInput);

                    repeaterContainer.appendChild(itemBox);
                });

                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'admin-btn admin-btn--secondary admin-btn--sm';
                addBtn.style.marginTop = '6px';
                addBtn.innerHTML = '<i class="fa-solid fa-plus" style="margin-right: 4px;"></i> ' + (config.translations.addItem || '');
                addBtn.addEventListener('click', () => {
                    items.push({ title: config.translations.newItem || '', description: '', url: '#', badge: '' });
                    block.props[fieldKey] = items;
                    renderInspector();
                    renderCanvas();
                    schedulePreview(200);
                });
                repeaterContainer.appendChild(addBtn);

                formGroup.appendChild(repeaterContainer);
            } else {
                const input = document.createElement('input');
                input.type = fieldDef.type === 'number' ? 'number' : 'text';
                input.className = 'admin-form-input';
                input.style.width = '100%';
                input.value = currentValue !== undefined ? currentValue : '';
                input.addEventListener('input', () => {
                    block.props[fieldKey] = fieldDef.type === 'number' ? parseInt(input.value, 10) || 0 : input.value;
                    renderCanvas();
                    schedulePreview(300);
                });
                formGroup.appendChild(input);
            }

            dom.inspectorForm.appendChild(formGroup);
        });
    }

    function schedulePreview(delay = 300) {
        clearTimeout(previewDebounceTimer);
        previewDebounceTimer = setTimeout(fetchPreview, delay);
    }

    function fetchPreview() {
        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();
        const thisSeq = ++previewSequence;

        const payload = {
            purpose: config.purpose,
            layout_id: layoutId,
            document: getCurrentDoc(),
            subject_translations: subjectTranslations,
            preheader_translations: preheaderTranslations,
            locale: currentLocale,
        };

        fetch(config.endpoints.preview, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
            signal: currentAbortController.signal,
        })
        .then(res => res.json())
        .then(data => {
            if (thisSeq !== previewSequence) return;

            if (data.success) {
                lastRenderedHtml = data.html || '';
                dom.previewIframe.srcdoc = data.html || '';
                dom.previewPlainText.textContent = data.plain_text || '';
            } else if (data.message && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: config.translations.previewWarning || '',
                    text: data.message,
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 3000,
                });
            }
        })
        .catch(err => {
            if (err.name === 'AbortError') return;
        });
    }

    function saveDraft() {
        const payload = {
            layout_id: layoutId,
            subject_translations: subjectTranslations,
            preheader_translations: preheaderTranslations,
            documents: documents,
        };

        fetch(config.endpoints.saveDraft, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                    });
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: config.translations.error || '',
                        text: data.message || config.translations.draftSaveFailed || '',
                    });
                }
            }
        })
        .catch(err => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: config.translations.error || '', text: err.message });
            }
        });
    }

    function publishDraft() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: config.translations.confirmPublish,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: config.translations.publish || '',
                cancelButtonText: config.translations.cancel,
            }).then(result => {
                if (result.isConfirmed) {
                    executePublish();
                }
            });
        } else {
            executePublish();
        }
    }

    function executePublish() {
        const payload = {
            layout_id: layoutId,
            subject_translations: subjectTranslations,
            preheader_translations: preheaderTranslations,
            documents: documents,
        };

        fetch(config.endpoints.publish, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    window.location.reload();
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: config.translations.publishError || '',
                        text: data.message,
                    });
                }
            }
        })
        .catch(err => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: config.translations.error || '', text: err.message });
            }
        });
    }

    function openTestSendModal() {
        if (typeof Swal === 'undefined') return;

        Swal.fire({
            title: config.translations.sendTest,
            input: 'email',
            inputLabel: config.translations.recipientEmail,
            inputPlaceholder: 'ornek@alanadi.com',
            showCancelButton: true,
            confirmButtonText: config.translations.sendTest,
            cancelButtonText: config.translations.cancel,
            showLoaderOnConfirm: true,
            preConfirm: (email) => {
                return fetch(config.endpoints.sendTest, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        recipient: email,
                        purpose: config.purpose,
                        template_id: config.templateId,
                        locale: currentLocale,
                    }),
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(json => { throw new Error(json.message || config.translations.sendFailed || ''); });
                    }
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(error.message);
                });
            },
            allowOutsideClick: () => !Swal.isLoading(),
        }).then((result) => {
            if (result.isConfirmed && result.value && result.value.success) {
                Swal.fire({
                    icon: 'success',
                    title: result.value.message,
                    timer: 2500,
                    showConfirmButton: false,
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', init);
})();
