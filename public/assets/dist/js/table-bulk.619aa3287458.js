(function () {
    'use strict';

    const ALLOWED_PER_PAGE = [5, 10, 20, 30, 40, 50];
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const swal = window.Swal || window.swal;
    const interpolate = function(template, values) {
        return Object.entries(values).reduce(function(result, entry) {
            return result.replaceAll(':' + entry[0], String(entry[1]));
        }, template || '');
    };
    const escapeHtml = function(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    };

    document.addEventListener('DOMContentLoaded', function () {
        initTableBulkActions();
        initTablePagination();
    });

    function initTableBulkActions() {
        document.querySelectorAll('[data-table-container]').forEach(function (container) {
            const masterCb = container.querySelector('[data-bulk-master]');
            const bulkBar = container.querySelector('[data-bulk-bar]');
            const countLabel = container.querySelector('[data-bulk-counter]');
            const bulkSelect = container.querySelector('[data-bulk-select]');
            const bulkApplyBtn = container.querySelector('[data-bulk-apply]');

            if (!masterCb) return;

            function getRowCheckboxes() {
                return Array.from(container.querySelectorAll('[data-bulk-row]'));
            }

            function updateBulkState() {
                const checkboxes = getRowCheckboxes();
                const visibleCheckboxes = checkboxes.filter(function (cb) {
                    const tr = cb.closest('tr');
                    const card = cb.closest('[data-table-card]');
                    const rowElem = tr || card;
                    return rowElem && !rowElem.classList.contains('table-client-hidden');
                });

                const checkedVisible = visibleCheckboxes.filter(function (cb) { return cb.checked; });
                const count = checkedVisible.length;

                if (countLabel) {
                    countLabel.textContent = count;
                }

                if (bulkBar) {
                    if (count > 0) {
                        bulkBar.classList.remove('hidden');
                        bulkBar.classList.add('active');
                    } else {
                        bulkBar.classList.remove('active');
                        bulkBar.classList.add('hidden');
                    }
                }

                if (masterCb) {
                    masterCb.checked = visibleCheckboxes.length > 0 && checkedVisible.length === visibleCheckboxes.length;
                    masterCb.indeterminate = count > 0 && count < visibleCheckboxes.length;
                }
            }

            masterCb.addEventListener('change', function () {
                const isChecked = masterCb.checked;
                getRowCheckboxes().forEach(function (cb) {
                    const tr = cb.closest('tr');
                    const card = cb.closest('[data-table-card]');
                    const rowElem = tr || card;
                    if (rowElem && !rowElem.classList.contains('table-client-hidden')) {
                        cb.checked = isChecked;
                    }
                });
                updateBulkState();
            });

            container.addEventListener('change', function (e) {
                if (e.target && e.target.matches('[data-bulk-row]')) {
                    updateBulkState();
                }
            });

            if (bulkApplyBtn) {
                bulkApplyBtn.addEventListener('click', function () {
                    let selectedAction = '';
                    const hiddenInput = container.querySelector('input[name="bulk_action"]');
                    const nativeSelect = container.querySelector('select[data-bulk-select]');
                    if (hiddenInput && hiddenInput.value) {
                        selectedAction = hiddenInput.value;
                    } else if (nativeSelect) {
                        selectedAction = nativeSelect.value;
                    }

                    if (!selectedAction) return;

                    const checkedIds = getRowCheckboxes()
                        .filter(function (cb) { return cb.checked; })
                        .map(function (cb) { return cb.value; });

                    if (checkedIds.length === 0) return;

                    const targetUrl = container.getAttribute('data-bulk-url') || '#';

                    if (selectedAction === 'transfer_owner') {
                        const userSelectElem = document.getElementById('bulkUserSelectSource');
                        let userOptionsHtml = userSelectElem ? userSelectElem.innerHTML : '';

                        if (swal) {
                            swal.fire({
                                title: uiText.bulkTransferTitle,
                                text: uiText.bulkTransferText,
                                html: `
                                    <div class="mt-3 text-left">
                                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1">${escapeHtml(uiText.bulkNewOwner)}</label>
                                        <select id="swalTargetUserId" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-brand-600">
                                            ${userOptionsHtml}
                                        </select>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: uiText.bulkTransferConfirm,
                                cancelButtonText: uiText.swalCancel,
                                preConfirm: function() {
                                    const sel = document.getElementById('swalTargetUserId');
                                    if (!sel || !sel.value) {
                                        swal.showValidationMessage(uiText.bulkSelectUserValidation);
                                        return false;
                                    }
                                    return sel.value;
                                }
                            }).then(function (result) {
                                if (result.isConfirmed && result.value) {
                                    submitBulkForm(targetUrl, selectedAction, checkedIds, { target_user_id: result.value });
                                }
                            });
                            return;
                        }
                    }

                    if (selectedAction === 'set_parent') {
                        const catTpl = document.getElementById('categoryTreeOptionsTemplate');
                        let catOptionsHtml = catTpl ? catTpl.innerHTML : '<option value="0">' + escapeHtml(uiText.bulkRootCategory) + '</option>';

                        if (swal) {
                            swal.fire({
                                title: uiText.bulkParentTitle,
                                text: uiText.bulkParentText,
                                html: `
                                    <div class="mt-3 text-left">
                                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1">${escapeHtml(uiText.bulkParentLabel)}</label>
                                        <select id="swalTargetParentId" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-brand-600">
                                            ${catOptionsHtml}
                                        </select>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: uiText.bulkParentConfirm,
                                cancelButtonText: uiText.swalCancel,
                                preConfirm: function() {
                                    const sel = document.getElementById('swalTargetParentId');
                                    return sel ? sel.value : '0';
                                }
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    submitBulkForm(targetUrl, selectedAction, checkedIds, { target_parent_id: result.value });
                                }
                            });
                            return;
                        }
                    }

                    if (selectedAction === 'set_roles') {
                        if (swal) {
                            swal.fire({
                                title: uiText.bulkRolesTitle,
                                text: uiText.bulkRolesText,
                                html: `
                                    <div class="mt-3 text-left space-y-3">
                                        <div class="flex items-center gap-4 p-2 bg-dark-bg rounded-xl border border-dark-border">
                                            <label class="flex items-center gap-1.5 text-xs font-bold text-emerald-400 cursor-pointer">
                                                <input type="radio" name="swal_access_type" value="whitelist" checked class="accent-emerald-500">
                                                <span>${escapeHtml(uiText.bulkWhitelist)}</span>
                                            </label>
                                            <label class="flex items-center gap-1.5 text-xs font-bold text-rose-400 cursor-pointer">
                                                <input type="radio" name="swal_access_type" value="blacklist" class="accent-rose-500">
                                                <span>${escapeHtml(uiText.bulkBlacklist)}</span>
                                            </label>
                                        </div>
                                        <div class="space-y-2 pt-1">
                                            <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                                                <input type="checkbox" id="role_admin" class="w-4 h-4 text-brand-600 rounded">
                                                <span>${escapeHtml(uiText.bulkAdministratorRole)}</span>
                                            </label>
                                            <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                                                <input type="checkbox" id="role_moderator" class="w-4 h-4 text-brand-600 rounded">
                                                <span>${escapeHtml(uiText.bulkModeratorRole)}</span>
                                            </label>
                                            <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                                                <input type="checkbox" id="role_member" class="w-4 h-4 text-brand-600 rounded">
                                                <span>${escapeHtml(uiText.bulkMemberRole)}</span>
                                            </label>
                                        </div>
                                        <p class="text-[11px] text-dark-muted mt-2">${escapeHtml(uiText.bulkRolesOpenHelp)}</p>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: uiText.bulkRolesConfirm,
                                cancelButtonText: uiText.swalCancel,
                                preConfirm: function() {
                                    const roles = [];
                                    if (document.getElementById('role_admin')?.checked) roles.push('admin');
                                    if (document.getElementById('role_moderator')?.checked) roles.push('moderator');
                                    if (document.getElementById('role_member')?.checked) roles.push('member');
                                    const accessTypeEl = document.querySelector('input[name="swal_access_type"]:checked');
                                    return {
                                        roles: roles,
                                        access_type: accessTypeEl ? accessTypeEl.value : 'whitelist'
                                    };
                                }
                            }).then(function (result) {
                                if (result.isConfirmed && result.value) {
                                    submitBulkForm(targetUrl, selectedAction, checkedIds, {
                                        'target_roles[]': result.value.roles,
                                        target_access_type: result.value.access_type
                                    });
                                }
                            });
                            return;
                        }
                    }

                    if (selectedAction === 'delete') {
                        if (swal) {
                            swal.fire({
                                icon: 'warning',
                                title: uiText.bulkDeleteModeTitle,
                                text: uiText.bulkDeleteModeText,
                                html: `
                                    <div class="mt-4 text-left space-y-2">
                                        <label class="flex items-start gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer hover:border-brand-500/40">
                                            <input type="radio" name="swal_delete_mode" value="reassign" checked class="mt-0.5 accent-brand-500">
                                            <div>
                                                <span class="block text-xs font-bold text-white">${escapeHtml(uiText.bulkDeleteReassignTitle)}</span>
                                                <span class="block text-[11px] text-dark-muted">${escapeHtml(uiText.bulkDeleteReassignHelp)}</span>
                                            </div>
                                        </label>
                                        <label class="flex items-start gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer hover:border-rose-500/40">
                                            <input type="radio" name="swal_delete_mode" value="cascade" class="mt-0.5 accent-rose-500">
                                            <div>
                                                <span class="block text-xs font-bold text-rose-400">${escapeHtml(uiText.bulkDeleteCascadeTitle)}</span>
                                                <span class="block text-[11px] text-dark-muted">${escapeHtml(uiText.bulkDeleteCascadeHelp)}</span>
                                            </div>
                                        </label>
                                    </div>
                                `,
                                showCancelButton: true,
                                confirmButtonText: uiText.bulkDeleteCategoriesConfirm,
                                confirmButtonColor: '#ef4444',
                                cancelButtonText: uiText.swalCancel,
                                preConfirm: function() {
                                    const modeEl = document.querySelector('input[name="swal_delete_mode"]:checked');
                                    return modeEl ? modeEl.value : 'reassign';
                                }
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    submitBulkForm(targetUrl, selectedAction, checkedIds, { delete_mode: result.value });
                                }
                            });
                            return;
                        }
                    }

                    const confirmActionsAttr = bulkBar ? bulkBar.getAttribute('data-confirm-actions') : null;
                    let confirmActions = [];
                    try {
                        confirmActions = JSON.parse(confirmActionsAttr || '[]');
                    } catch (error) {
                        console.error(error);
                    }

                    const actionOption = nativeSelect ? nativeSelect.options[nativeSelect.selectedIndex] : null;
                    const requiresConfirm = (actionOption && actionOption.getAttribute('data-confirm') === 'true') || confirmActions.includes(selectedAction);

                    if (requiresConfirm && swal) {
                        swal.fire({
                            icon: 'warning',
                            title: container.getAttribute('data-msg-bulk-title') || uiText.swalWarning,
                            text: interpolate(container.getAttribute('data-msg-bulk-text'), { count: checkedIds.length }),
                            showCancelButton: true,
                            confirmButtonText: uiText.bulkGenericConfirmApply,
                            cancelButtonText: uiText.swalCancel
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                submitBulkForm(targetUrl, selectedAction, checkedIds);
                            }
                        });
                    } else {
                        submitBulkForm(targetUrl, selectedAction, checkedIds);
                    }
                });
            }
        });
    }

    function submitBulkForm(url, action, ids, extraParams) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
        }

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'bulk_action';
        actionInput.value = action;
        form.appendChild(actionInput);

        ids.forEach(function (id) {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'selected_ids[]';
            idInput.value = id;
            form.appendChild(idInput);
            const idInputAlt = document.createElement('input');
            idInputAlt.type = 'hidden';
            idInputAlt.name = 'ids[]';
            idInputAlt.value = id;
            form.appendChild(idInputAlt);
        });

        if (extraParams && typeof extraParams === 'object') {
            Object.keys(extraParams).forEach(function (key) {
                const val = extraParams[key];
                if (Array.isArray(val)) {
                    val.forEach(function (v) {
                        const extraInput = document.createElement('input');
                        extraInput.type = 'hidden';
                        extraInput.name = key.endsWith('[]') ? key : key + '[]';
                        extraInput.value = v;
                        form.appendChild(extraInput);
                    });
                } else {
                    const extraInput = document.createElement('input');
                    extraInput.type = 'hidden';
                    extraInput.name = key;
                    extraInput.value = val;
                    form.appendChild(extraInput);
                }
            });
        }

        document.body.appendChild(form);
        form.submit();
    }

    function initTablePagination() {
        document.querySelectorAll('[data-table-container]').forEach(function (container) {
            const pageBtns = container.querySelectorAll('[data-page-btn]');
            const perPageSelect = container.querySelector('[data-per-page-select]');

            if (pageBtns.length === 0 && !perPageSelect) return;

            pageBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetPage = parseInt(btn.getAttribute('data-page-btn'), 10);
                    if (isNaN(targetPage)) return;

                    let perPage = perPageSelect ? parseInt(perPageSelect.value, 10) : 10;
                    if (!ALLOWED_PER_PAGE.includes(perPage)) {
                        perPage = 10;
                    }
                    renderClientPagination(container, targetPage, perPage);
                });
            });

            if (perPageSelect) {
                perPageSelect.addEventListener('change', function () {
                    let perPage = parseInt(perPageSelect.value, 10);
                    if (!ALLOWED_PER_PAGE.includes(perPage)) {
                        perPage = 10;
                        perPageSelect.value = 10;
                    }
                    renderClientPagination(container, 1, perPage);
                });
            }
        });
    }

    function renderClientPagination(container, page, perPage) {
        if (!ALLOWED_PER_PAGE.includes(perPage)) {
            perPage = 10;
        }

        const trs = Array.from(container.querySelectorAll('tbody tr[data-table-row]'));
        const cards = Array.from(container.querySelectorAll('[data-table-card]'));

        const totalItems = trs.length;
        const totalPages = Math.ceil(totalItems / perPage) || 1;
        const currentPage = Math.max(1, Math.min(page, totalPages));

        const startIndex = (currentPage - 1) * perPage;
        const endIndex = Math.min(startIndex + perPage, totalItems);

        trs.forEach(function (tr, idx) {
            tr.classList.toggle('table-client-hidden', idx < startIndex || idx >= endIndex);
        });

        cards.forEach(function (card, idx) {
            card.classList.toggle('table-client-hidden', idx < startIndex || idx >= endIndex);
        });

        const showingFrom = container.querySelector('[data-pagination-from]');
        const showingTo = container.querySelector('[data-pagination-to]');
        const showingTotal = container.querySelector('[data-pagination-total]');

        if (showingFrom) showingFrom.textContent = (totalItems > 0 ? (startIndex + 1) : 0);
        if (showingTo) showingTo.textContent = endIndex;
        if (showingTotal) showingTotal.textContent = totalItems;

        container.querySelectorAll('[data-page-btn]').forEach(function (btn) {
            const pageNum = parseInt(btn.getAttribute('data-page-btn'), 10);
            if (pageNum === currentPage) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-category-delete-modal]');
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();

        const catName = btn.getAttribute('data-cat-name') || '';
        const childCount = btn.getAttribute('data-child-count') || '1';
        const delUrl = btn.getAttribute('data-del-url') || '';

        if (swal) {
            swal.fire({
                icon: 'warning',
                title: interpolate(uiText.bulkCategoryDeleteTitle, { name: catName }),
                text: interpolate(uiText.bulkSingleDeleteText, { count: childCount }),
                html: `
                    <div class="mt-4 text-left space-y-2">
                        <label class="flex items-start gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer hover:border-brand-500/40">
                            <input type="radio" name="swal_single_delete_mode" value="reassign" checked class="mt-0.5 accent-brand-500">
                            <div>
                                <span class="block text-xs font-bold text-white">${escapeHtml(uiText.bulkDeleteReassignTitle)}</span>
                                <span class="block text-[11px] text-dark-muted">${escapeHtml(uiText.bulkSingleReassignHelp)}</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer hover:border-rose-500/40">
                            <input type="radio" name="swal_single_delete_mode" value="cascade" class="mt-0.5 accent-rose-500">
                            <div>
                                <span class="block text-xs font-bold text-rose-400">${escapeHtml(uiText.bulkDeleteCascadeTitle)}</span>
                                <span class="block text-[11px] text-dark-muted">${escapeHtml(uiText.bulkCategoryDeleteCascadeHelp)}</span>
                            </div>
                        </label>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: uiText.bulkCategoryDeleteConfirm,
                confirmButtonColor: '#ef4444',
                cancelButtonText: uiText.swalCancel,
                preConfirm: function() {
                    const modeEl = document.querySelector('input[name="swal_single_delete_mode"]:checked');
                    return modeEl ? modeEl.value : 'reassign';
                }
            }).then(function (result) {
                if (result.isConfirmed && result.value) {
                    submitBulkForm(delUrl, 'delete', [btn.getAttribute('data-cat-id')], { delete_mode: result.value });
                }
            });
        }
    });
})();
