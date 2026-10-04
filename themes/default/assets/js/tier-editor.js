(function () {
    let saveTimeout = null;
    let isSaving = false;

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function initTierEditor() {
        const editor = document.querySelector('[data-tier-editor]');
        if (!editor) return;

        const tierListId = editor.dataset.tierListId || null;
        const rowsContainer = editor.querySelector('[data-tier-rows]');
        const poolContainer = editor.querySelector('[data-tier-pool]');
        const saveStatusEl = editor.querySelector('[data-save-status]');

        if (typeof Sortable !== 'undefined') {
            if (rowsContainer) {
                new Sortable(rowsContainer, {
                    animation: 150,
                    handle: '.tier-row__header',
                    ghostClass: 'tier-sortable-ghost',
                    onEnd: scheduleAutoSave,
                });
            }

            const itemContainers = editor.querySelectorAll('[data-tier-items]');
            itemContainers.forEach(container => {
                new Sortable(container, {
                    group: 'tier-items',
                    animation: 150,
                    ghostClass: 'tier-sortable-ghost',
                    chosenClass: 'tier-sortable-chosen',
                    onEnd: scheduleAutoSave,
                });
            });

            if (poolContainer) {
                new Sortable(poolContainer, {
                    group: 'tier-items',
                    animation: 150,
                    ghostClass: 'tier-sortable-ghost',
                    chosenClass: 'tier-sortable-chosen',
                    onEnd: scheduleAutoSave,
                });
            }
        }

        bindRowActions(editor);
        bindTitleAndMetaInputs(editor);
        bindSearchModal(editor);
    }

    function bindRowActions(editor) {
        editor.addEventListener('click', function (e) {
            const addRowBtn = e.target.closest('[data-action="add-row"]');
            if (addRowBtn) {
                e.preventDefault();
                addNewRow(editor);
                return;
            }

            const deleteRowBtn = e.target.closest('[data-action="delete-row"]');
            if (deleteRowBtn) {
                e.preventDefault();
                deleteRow(deleteRowBtn.closest('.tier-row'), editor);
                return;
            }

            const moveUpBtn = e.target.closest('[data-action="move-up"]');
            if (moveUpBtn) {
                e.preventDefault();
                const row = moveUpBtn.closest('.tier-row');
                if (row.previousElementSibling) {
                    row.parentNode.insertBefore(row, row.previousElementSibling);
                    scheduleAutoSave();
                }
                return;
            }

            const moveDownBtn = e.target.closest('[data-action="move-down"]');
            if (moveDownBtn) {
                e.preventDefault();
                const row = moveDownBtn.closest('.tier-row');
                if (row.nextElementSibling) {
                    row.parentNode.insertBefore(row.nextElementSibling, row);
                    scheduleAutoSave();
                }
                return;
            }

            const removeItemBtn = e.target.closest('[data-action="remove-item"]');
            if (removeItemBtn) {
                e.preventDefault();
                const item = removeItemBtn.closest('.tier-item');
                const pool = editor.querySelector('[data-tier-pool]');
                if (pool && item.parentNode !== pool) {
                    pool.appendChild(item);
                } else {
                    item.remove();
                }
                scheduleAutoSave();
                return;
            }
        });

        editor.addEventListener('input', function (e) {
            if (e.target.matches('.tier-row__label') || e.target.matches('[data-row-color]')) {
                const row = e.target.closest('.tier-row');
                if (e.target.matches('[data-row-color]')) {
                    const header = row.querySelector('.tier-row__header');
                    if (header) {
                        header.style.backgroundColor = e.target.value;
                    }
                }
                scheduleAutoSave();
            }
        });
    }

    function bindTitleAndMetaInputs(editor) {
        const inputs = editor.querySelectorAll('[data-meta-input]');
        inputs.forEach(input => {
            input.addEventListener('input', scheduleAutoSave);
            input.addEventListener('change', scheduleAutoSave);
        });
    }

    function addNewRow(editor) {
        const rowsContainer = editor.querySelector('[data-tier-rows]');
        if (!rowsContainer) return;

        const rowCount = rowsContainer.children.length;
        const colors = ['#ff7f7f', '#ffbf7f', '#ffff7f', '#7fff7f', '#7fbfff', '#bf7fff'];
        const color = colors[rowCount % colors.length];

        const row = document.createElement('div');
        row.className = 'tier-row';
        row.dataset.rowId = 'row_' + Date.now();
        row.innerHTML = `
            <div class="tier-row__header" style="background-color: ${color}">
                <input type="text" class="tier-row__label" value="NEW" />
            </div>
            <div class="tier-row__items" data-tier-items></div>
            <div class="tier-row__actions">
                <input type="color" data-row-color value="${color}" class="tier-row__color-input" />
                <button type="button" class="tier-row-btn" data-action="move-up"><i class="fa-solid fa-arrow-up"></i></button>
                <button type="button" class="tier-row-btn" data-action="move-down"><i class="fa-solid fa-arrow-down"></i></button>
                <button type="button" class="tier-row-btn" data-action="delete-row"><i class="fa-solid fa-trash"></i></button>
            </div>
        `;

        rowsContainer.appendChild(row);

        const itemsEl = row.querySelector('[data-tier-items]');
        if (typeof Sortable !== 'undefined' && itemsEl) {
            new Sortable(itemsEl, {
                group: 'tier-items',
                animation: 150,
                ghostClass: 'tier-sortable-ghost',
                chosenClass: 'tier-sortable-chosen',
                onEnd: scheduleAutoSave,
            });
        }

        scheduleAutoSave();
    }

    function deleteRow(row, editor) {
        if (!row) return;

        const pool = editor.querySelector('[data-tier-pool]');
        const items = row.querySelectorAll('.tier-item');
        if (pool) {
            items.forEach(item => pool.appendChild(item));
        }

        row.remove();
        scheduleAutoSave();
    }

    function bindSearchModal(editor) {
        const modal = document.querySelector('[data-media-search-modal]');
        const openBtn = editor.querySelector('[data-action="open-search-modal"]');
        if (!modal || !openBtn) return;

        const searchInput = modal.querySelector('[data-search-input]');
        const resultsContainer = modal.querySelector('[data-search-results]');
        const typeSelect = modal.querySelector('[data-search-type]');
        const providerSelect = modal.querySelector('[data-search-provider]');
        const closeBtn = modal.querySelector('[data-modal-close]');

        openBtn.addEventListener('click', () => {
            modal.style.display = 'flex';
            if (searchInput) searchInput.focus();
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }

        let searchDebounce = null;
        function performSearch() {
            const query = searchInput ? searchInput.value.trim() : '';
            if (query.length < 2) return;

            const type = typeSelect ? typeSelect.value : 'anime';
            const provider = providerSelect ? providerSelect.value : '';

            resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center;"><i class="fa-solid fa-spinner fa-spin"></i></div>';

            const url = `/api/v1/media/search?q=${encodeURIComponent(query)}&type=${encodeURIComponent(type)}&provider=${encodeURIComponent(provider)}`;

            fetch(url)
                .then(res => res.json())
                .then(data => {
                    resultsContainer.innerHTML = '';
                    const items = data.items || [];
                    if (items.length === 0) {
                        const emptyText = resultsContainer.dataset.noResults || resultsContainer.dataset.emptyText || '';
                        resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center; color: var(--theme-text-muted);">' + escapeHtml(emptyText) + '</div>';
                        return;
                    }

                    items.forEach(item => {
                        const card = document.createElement('div');
                        card.className = 'media-card';
                        card.style.cursor = 'pointer';
                        const titleStr = item.titleRomaji || item.title || '';
                        const safeTitle = escapeHtml(titleStr);
                        const coverUrl = item.coverImage || '/themes/default/assets/images/placeholder-cover.jpg';
                        const safeCover = encodeURI(coverUrl);
                        card.innerHTML = `
                            <div class="media-card__cover-wrap">
                                <img src="${safeCover}" alt="${safeTitle}" class="media-card__cover" loading="lazy" />
                            </div>
                            <div class="media-card__content">
                                <h4 class="media-card__title">${safeTitle}</h4>
                                <button type="button" class="media-btn media-btn--primary media-btn--sm" style="margin-top:0.5rem;" aria-label="Add">+</button>
                            </div>
                        `;

                        card.addEventListener('click', () => {
                            importAndAddItem(item, editor, modal);
                        });

                        resultsContainer.appendChild(card);
                    });
                })
                .catch(() => {
                    const errorText = resultsContainer.dataset.errorText || '';
                    resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center; color: #f56565;">' + escapeHtml(errorText) + '</div>';
                });
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(performSearch, 400);
            });
        }

        if (typeSelect) typeSelect.addEventListener('change', performSearch);
        if (providerSelect) providerSelect.addEventListener('change', performSearch);
    }

    function importAndAddItem(itemDTO, editor, modal) {
        const importUrl = editor?.dataset?.importUrl || '';
        if (!importUrl) return;

        fetch(importUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                provider: itemDTO.provider,
                provider_item_id: itemDTO.providerItemId,
                type: itemDTO.type,
            }),
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.item) {
                addItemToPool(data.item, editor);
                if (modal) modal.style.display = 'none';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.item.title + ' havuza eklendi',
                        showConfirmButton: false,
                        timer: 2000,
                    });
                }
            }
        });
    }

    function addItemToPool(item, editor) {
        const pool = editor.querySelector('[data-tier-pool]');
        if (!pool) return;

        const el = document.createElement('div');
        el.className = 'tier-item';
        el.dataset.itemId = item.id;
        const itemTitle = item.title || '';
        el.innerHTML = `
            <img src="${item.cover_image || '/themes/default/assets/images/placeholder-cover.jpg'}" alt="${itemTitle}" class="tier-item__cover" loading="lazy" />
            <div class="tier-item__title">${itemTitle}</div>
            <button type="button" class="tier-item__remove" data-action="remove-item" aria-label="Remove">&times;</button>
        `;

        pool.appendChild(el);
        scheduleAutoSave();
    }

    function scheduleAutoSave() {
        clearTimeout(saveTimeout);
        const saveStatusEl = document.querySelector('[data-save-status]');
        if (saveStatusEl) {
            saveStatusEl.className = 'tier-save-status tier-save-status--saving';
            saveStatusEl.textContent = 'Kaydediliyor...';
        }

        saveTimeout = setTimeout(saveTierList, 600);
    }

    function serializeTiers(editor) {
        const rows = [];
        const rowEls = editor.querySelectorAll('.tier-row');
        rowEls.forEach((row, idx) => {
            const labelInput = row.querySelector('.tier-row__label');
            const colorInput = row.querySelector('[data-row-color]');
            const header = row.querySelector('.tier-row__header');
            const itemEls = row.querySelectorAll('.tier-item');

            const itemIds = [];
            itemEls.forEach(item => {
                if (item.dataset.itemId) {
                    itemIds.push(parseInt(item.dataset.itemId, 10));
                }
            });

            rows.push({
                id: row.dataset.rowId || 'row_' + idx,
                label: labelInput ? labelInput.value : 'Row ' + idx,
                color: colorInput ? colorInput.value : (header ? header.style.backgroundColor : '#ff7f7f'),
                items: itemIds,
            });
        });

        const poolIds = [];
        const poolItemEls = editor.querySelectorAll('[data-tier-pool] .tier-item');
        poolItemEls.forEach(item => {
            if (item.dataset.itemId) {
                poolIds.push(parseInt(item.dataset.itemId, 10));
            }
        });

        return {
            rows: rows,
            pool: poolIds,
        };
    }

    function saveTierList() {
        const editor = document.querySelector('[data-tier-editor]');
        if (!editor || isSaving) return;

        const tierListId = editor.dataset.tierListId;
        const titleInput = editor.querySelector('[data-tier-title]');
        const descInput = editor.querySelector('[data-tier-description]');
        const visibilitySelect = editor.querySelector('[data-tier-visibility]');
        const coverEntrySelect = editor.querySelector('[data-tier-cover-entry]');
        const saveStatusEl = editor.querySelector('[data-save-status]');

        const payload = {
            title: titleInput ? titleInput.value : 'Untitled Tier List',
            description: descInput ? descInput.value : '',
            visibility: visibilitySelect ? visibilitySelect.value : 'public',
            cover_entry_id: coverEntrySelect && coverEntrySelect.value ? parseInt(coverEntrySelect.value, 10) : null,
            tiers: serializeTiers(editor),
        };

        isSaving = true;

        const baseUrl = editor.dataset.saveUrl || '';
        if (!baseUrl) return;

        const url = tierListId ? `${baseUrl}/${tierListId}` : baseUrl;
        const method = tierListId ? 'PUT' : 'POST';

        fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        })
        .then(res => res.json())
        .then(data => {
            isSaving = false;
            if (data.success) {
                if (!tierListId && data.tier_list && data.tier_list.id) {
                    editor.dataset.tierListId = data.tier_list.id;
                    if (editor.dataset.editUrlPattern) {
                        const editUrl = editor.dataset.editUrlPattern.replace('999999', String(data.tier_list.id));
                        window.history.replaceState({}, '', editUrl);
                    }
                }
                if (saveStatusEl) {
                    saveStatusEl.className = 'tier-save-status tier-save-status--saved';
                    saveStatusEl.textContent = editor.dataset.savedText || '';
                }
            } else {
                if (saveStatusEl) {
                    saveStatusEl.className = 'tier-save-status tier-save-status--error';
                    saveStatusEl.textContent = data.error ? ((editor.dataset.saveErrorText || '') + ': ' + data.error) : (editor.dataset.saveErrorText || '');
                }
            }
        })
        .catch(() => {
            isSaving = false;
            if (saveStatusEl) {
                saveStatusEl.className = 'tier-save-status tier-save-status--error';
                saveStatusEl.textContent = editor.dataset.saveErrorText || '';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initTierEditor);
    document.addEventListener('htmx:afterSwap', initTierEditor);
})();
