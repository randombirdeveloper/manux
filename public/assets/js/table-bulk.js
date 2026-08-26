(function () {
    'use strict';

    const ALLOWED_PER_PAGE = [5, 10, 20, 30, 40, 50];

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
                    return rowElem && rowElem.style.display !== 'none';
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
                    if (rowElem && rowElem.style.display !== 'none') {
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

                    const confirmActionsAttr = bulkBar ? bulkBar.getAttribute('data-confirm-actions') : null;
                    let confirmActions = [];
                    try {
                        confirmActions = JSON.parse(confirmActionsAttr || '[]');
                    } catch (e) {
                    }

                    const actionOption = nativeSelect ? nativeSelect.options[nativeSelect.selectedIndex] : null;
                    const requiresConfirm = (actionOption && actionOption.getAttribute('data-confirm') === 'true') || confirmActions.includes(selectedAction);
                    const targetUrl = container.getAttribute('data-bulk-url') || '#';

                    if (requiresConfirm && typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: container.getAttribute('data-msg-bulk-title') || 'Toplu İşlem Onayı',
                            text: (container.getAttribute('data-msg-bulk-text') || 'Seçilen :count kayıt için bu işlem uygulanacak.').replace(':count', checkedIds.length),
                            showCancelButton: true,
                            confirmButtonColor: '#e11d48',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Evet, Uygula',
                            cancelButtonText: 'İptal'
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

    function submitBulkForm(url, action, ids) {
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
            idInput.name = 'ids[]';
            idInput.value = id;
            form.appendChild(idInput);
        });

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
            tr.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
        });

        cards.forEach(function (card, idx) {
            card.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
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
})();
