(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initModals();
        initDeleteConfirmation();
        initPermissionSearch();
        initBulkSelectActions();
        initPermissionTabs();
        initAccordionAndGroupToggles();
    });

    function initModals() {
        const createBtn = document.getElementById('btn-open-create-role');
        const createModal = document.getElementById('modal-create-role');

        if (createBtn && createModal) {
            createBtn.addEventListener('click', function () {
                createModal.classList.add('active');
            });
        }

        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-close-modal');
                const modal = document.getElementById(targetId);
                if (modal) {
                    modal.classList.remove('active');
                }
            });
        });

        document.querySelectorAll('.roles-modal-backdrop').forEach(function (backdrop) {
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) {
                    backdrop.classList.remove('active');
                }
            });
        });
    }

    function initDeleteConfirmation() {
        document.querySelectorAll('[data-action="delete-role"]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const isSystem = btn.getAttribute('data-is-system') === 'true';
                const deleteUrl = btn.getAttribute('data-delete-url');

                const sysTitle = btn.getAttribute('data-msg-system-title') || '';
                const sysText = btn.getAttribute('data-msg-system-text') || '';
                const confirmTitle = btn.getAttribute('data-msg-confirm-title') || '';
                const confirmText = btn.getAttribute('data-msg-confirm-text') || '';

                if (isSystem) {
                    if (window.AppNotify?.warning) {
                        window.AppNotify.warning(sysText, sysTitle);
                    }
                    return;
                }

                const doSubmit = function () {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = deleteUrl;

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    form.appendChild(methodInput);

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    if (csrfToken) {
                        const csrfInput = document.createElement('input');
                        csrfInput.type = 'hidden';
                        csrfInput.name = '_token';
                        csrfInput.value = csrfToken;
                        form.appendChild(csrfInput);
                    }

                    document.body.appendChild(form);
                    form.submit();
                };

                if (window.AppNotify?.['confirm']) {
                    window.AppNotify['confirm']({
                        title: confirmTitle,
                        text: confirmText,
                        confirmButtonText: btn.getAttribute('data-msg-confirm-yes') || '',
                        cancelButtonText: btn.getAttribute('data-msg-confirm-no') || ''
                    }).then(function (result) {
                        if (result && result.isConfirmed) {
                            doSubmit();
                        }
                    });
                } else {
                    const swal = window.getSwalDark ? window.getSwalDark() : (typeof Swal !== 'undefined' ? Swal : null);
                    if (swal) {
                        swal.fire({
                            icon: 'warning',
                            title: confirmTitle,
                            text: confirmText,
                            showCancelButton: true,
                            confirmButtonText: btn.getAttribute('data-msg-confirm-yes') || '',
                            cancelButtonText: btn.getAttribute('data-msg-confirm-no') || ''
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                doSubmit();
                            }
                        });
                    }
                }
            });
        });
    }

    function initPermissionSearch() {
        const searchInput = document.querySelector('.data-permission-search');
        if (!searchInput) return;

        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                const query = searchInput.value.toLowerCase().trim();
                requestAnimationFrame(function () {
                    document.querySelectorAll('[data-perm-item]').forEach(function (item) {
                        const text = item.getAttribute('data-perm-item') || '';
                        item.classList.toggle('permission-filter-hidden', query !== '' && !text.includes(query));
                    });

                    if (query !== '') {
                        document.querySelectorAll('[data-permission-group]').forEach(function (group) {
                            group.classList.remove('permission-filter-hidden');
                        });
                    } else {
                        const activeTab = document.querySelector('[data-perm-tab].active');
                        if (activeTab) {
                            activeTab.click();
                        }
                    }
                });
            }, 80);
        });
    }

    let globalUpdateTabCounts = null;

    function initPermissionTabs() {
        const tabBtns = document.querySelectorAll('[data-perm-tab]');
        if (!tabBtns.length) return;

        const updateTabCounts = function () {
            requestAnimationFrame(function () {
                const allCheckboxes = Array.from(document.querySelectorAll('[data-perm-checkbox]'));
                const totalAll = allCheckboxes.length;
                const checkedAll = allCheckboxes.filter(function (cb) { return cb.checked; }).length;

                tabBtns.forEach(function (btn) {
                    const groupKey = btn.getAttribute('data-perm-tab');
                    const countBadge = btn.querySelector('[data-tab-count]');
                    if (!countBadge) return;

                    let total = 0;
                    let checked = 0;

                    if (groupKey === 'all') {
                        total = totalAll;
                        checked = checkedAll;
                    } else {
                        const group = document.querySelector('[data-group-key="' + groupKey + '"]');
                        if (group) {
                            const groupCbs = Array.from(group.querySelectorAll('[data-perm-checkbox]'));
                            total = groupCbs.length;
                            checked = groupCbs.filter(function (cb) { return cb.checked; }).length;
                        }
                    }

                    countBadge.textContent = checked + '/' + total;
                    const stateClass = checked === 0 ? 'count-empty' : (checked === total && total > 0 ? 'count-full' : 'count-partial');
                    countBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold perm-tab-count ' + stateClass;
                });
            });
        };

        globalUpdateTabCounts = updateTabCounts;

        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetKey = btn.getAttribute('data-perm-tab');

                tabBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');

                requestAnimationFrame(function () {
                    document.querySelectorAll('[data-permission-group]').forEach(function (group) {
                        const groupKey = group.getAttribute('data-group-key');
                        group.classList.toggle('permission-filter-hidden', targetKey !== 'all' && groupKey !== targetKey);
                    });
                });
            });

            btn.addEventListener('dblclick', function (e) {
                e.preventDefault();
                const targetKey = btn.getAttribute('data-perm-tab');
                let targetCheckboxes = [];

                if (targetKey === 'all') {
                    targetCheckboxes = document.querySelectorAll('[data-perm-checkbox]');
                } else {
                    const group = document.querySelector('[data-group-key="' + targetKey + '"]');
                    if (group) {
                        targetCheckboxes = group.querySelectorAll('[data-perm-checkbox]');
                    }
                }

                if (!targetCheckboxes.length) return;

                const allChecked = Array.from(targetCheckboxes).every(function (cb) { return cb.checked; });
                targetCheckboxes.forEach(function (cb) {
                    cb.checked = !allChecked;
                });

                if (typeof globalUpdateTabCounts === 'function') {
                    globalUpdateTabCounts();
                }
            });
        });

        document.querySelectorAll('[data-perm-checkbox]').forEach(function (cb) {
            cb.addEventListener('change', updateTabCounts);
        });

        updateTabCounts();
    }

    function initBulkSelectActions() {
        const selectAllBtn = document.querySelector('[data-action="select-all"]');
        const deselectAllBtn = document.querySelector('[data-action="deselect-all"]');

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                document.querySelectorAll('[data-perm-checkbox]').forEach(function (cb) {
                    const item = cb.closest('[data-perm-item]');
                    const group = cb.closest('[data-permission-group]');
                    if (item && !item.classList.contains('permission-filter-hidden') && group && !group.classList.contains('permission-filter-hidden')) {
                        cb.checked = true;
                    }
                });
                if (typeof globalUpdateTabCounts === 'function') {
                    globalUpdateTabCounts();
                }
            });
        }

        if (deselectAllBtn) {
            deselectAllBtn.addEventListener('click', function () {
                document.querySelectorAll('[data-perm-checkbox]').forEach(function (cb) {
                    const item = cb.closest('[data-perm-item]');
                    const group = cb.closest('[data-permission-group]');
                    if (item && !item.classList.contains('permission-filter-hidden') && group && !group.classList.contains('permission-filter-hidden')) {
                        cb.checked = false;
                    }
                });
                if (typeof globalUpdateTabCounts === 'function') {
                    globalUpdateTabCounts();
                }
            });
        }
    }

    function initAccordionAndGroupToggles() {
        document.addEventListener('click', function (e) {
            const groupBtn = e.target.closest('[data-group-toggle]');
            if (groupBtn) {
                e.preventDefault();
                e.stopPropagation();

                const card = groupBtn.closest('[data-permission-group]');
                if (card) {
                    const checkboxes = card.querySelectorAll('[data-perm-checkbox]');
                    if (checkboxes.length) {
                        const allChecked = Array.from(checkboxes).every(function (cb) { return cb.checked; });
                        checkboxes.forEach(function (cb) {
                            cb.checked = !allChecked;
                        });
                        if (typeof globalUpdateTabCounts === 'function') {
                            globalUpdateTabCounts();
                        }
                    }
                }
                return;
            }

            const accordionHeader = e.target.closest('[data-accordion-toggle]');
            if (accordionHeader) {
                const targetId = accordionHeader.getAttribute('data-accordion-toggle');
                const content = document.getElementById(targetId);
                const chevron = accordionHeader.querySelector('[data-chevron]');

                if (content) {
                    content.classList.toggle('hidden');
                    if (chevron) {
                        chevron.classList.toggle('collapsed');
                    }
                }
            }
        });
    }
})();
