document.addEventListener('DOMContentLoaded', () => {
    const applyCspStyles = (element, rules) => window.CspStyleRegistry?.apply(element, rules);
    const clearCspStyles = (element) => window.CspStyleRegistry?.clear(element);
    const colorRules = (backgroundColor, textColor) => ({
        'background-color': backgroundColor,
        ...(textColor ? { color: textColor } : {})
    });

    document.querySelectorAll('[data-dynamic-bg]').forEach(el => {
        applyCspStyles(el, colorRules(el.dataset.dynamicBg, el.dataset.dynamicText));
    });

    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const interpolate = (template, values) => window.AdminUtils?.interpolate(template, values) || Object.entries(values || {}).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );
    const escapeHtml = (value) => window.AdminUtils?.escapeHtml(value) || String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const safeInternalUrl = (value) => window.AdminUtils?.safeInternalUrl(value) || '';

    const isMobileDevice = () => window.innerWidth < 768;

    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-mybb-dropdown-toggle]');
        if (toggleBtn) {
            e.preventDefault();
            e.stopPropagation();
            const menuId = toggleBtn.getAttribute('data-mybb-dropdown-toggle');
            const menu = document.getElementById(menuId);
            const chevron = toggleBtn.querySelector('.mybb-chevron');

            document.querySelectorAll('.mybb-dropdown-menu').forEach(m => {
                if (m.id !== menuId) m.classList.add('hidden');
            });
            document.querySelectorAll('.mybb-chevron').forEach(c => {
                if (c !== chevron) c.classList.remove('rotate-180');
            });

            if (menu) menu.classList.toggle('hidden');
            if (chevron) chevron.classList.toggle('rotate-180');
            return;
        }

        if (!e.target.closest('.mybb-tab-group')) {
            document.querySelectorAll('.mybb-dropdown-menu').forEach(m => m.classList.add('hidden'));
            document.querySelectorAll('.mybb-chevron').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    document.querySelectorAll('.mybb-tab-group').forEach(group => {
        let hoverTimeout;
        const toggleBtn = group.querySelector('[data-mybb-dropdown-toggle]');
        const menuId = toggleBtn ? toggleBtn.getAttribute('data-mybb-dropdown-toggle') : null;
        const menu = menuId ? document.getElementById(menuId) : null;
        const chevron = toggleBtn ? toggleBtn.querySelector('.mybb-chevron') : null;

        if (group && menu) {
            group.addEventListener('mouseenter', () => {
                clearTimeout(hoverTimeout);
                document.querySelectorAll('.mybb-dropdown-menu').forEach(m => {
                    if (m !== menu) m.classList.add('hidden');
                });
                menu.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            });

            group.addEventListener('mouseleave', () => {
                hoverTimeout = setTimeout(() => {
                    menu.classList.add('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                }, 200);
            });
        }
    });

    document.querySelectorAll('[data-sort-key]').forEach(th => {
        th.addEventListener('click', () => {
            const table = th.closest('table');
            if (!table) return;
            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            const colIdx = Array.from(th.parentElement.children).indexOf(th);
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const currentDir = th.dataset.sortDir || 'none';
            const newDir = currentDir === 'asc' ? 'desc' : 'asc';

            table.querySelectorAll('[data-sort-key]').forEach(h => {
                h.dataset.sortDir = 'none';
                h.setAttribute('aria-sort', 'none');
                const icon = h.querySelector('.sort-icon');
                if (icon) icon.className = 'sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-[10px]';
            });

            th.dataset.sortDir = newDir;
            th.setAttribute('aria-sort', newDir === 'asc' ? 'ascending' : 'descending');
            const icon = th.querySelector('.sort-icon');
            if (icon) {
                icon.className = newDir === 'asc'
                    ? 'sort-icon fa-solid fa-sort-up text-brand-500 ml-1 text-[10px]'
                    : 'sort-icon fa-solid fa-sort-down text-brand-500 ml-1 text-[10px]';
            }

            rows.sort((a, b) => {
                const aText = (a.children[colIdx]?.textContent || '').trim().toLowerCase();
                const bText = (b.children[colIdx]?.textContent || '').trim().toLowerCase();
                const aNum = parseFloat(aText.replace(/[^0-9.-]/g, ''));
                const bNum = parseFloat(bText.replace(/[^0-9.-]/g, ''));
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    return newDir === 'asc' ? aNum - bNum : bNum - aNum;
                }
                return newDir === 'asc' ? aText.localeCompare(bText) : bText.localeCompare(aText);
            });

            rows.forEach(row => tbody.appendChild(row));
        });
    });

    document.addEventListener('keydown', (e) => {
        const sortHeader = e.target.closest('[data-sort-key]');
        if (!sortHeader || !['Enter', ' '].includes(e.key)) return;
        e.preventDefault();
        sortHeader.click();
    });

    const debouncedSearchFilter = window.AdminUtils?.debounce ? window.AdminUtils.debounce((searchInput) => {
        const container = searchInput.closest('.data-table-container');
        if (!container) return;
        const q = searchInput.value.toLowerCase().trim();
        container.querySelectorAll('[data-table-row], [data-table-card]').forEach(item => {
            const text = (item.dataset.searchText || '').toLowerCase();
            item.classList.toggle('table-client-hidden', !text.includes(q));
        });
    }, 150) : (searchInput) => {
        const container = searchInput.closest('.data-table-container');
        if (!container) return;
        const q = searchInput.value.toLowerCase().trim();
        container.querySelectorAll('[data-table-row], [data-table-card]').forEach(item => {
            const text = (item.dataset.searchText || '').toLowerCase();
            item.classList.toggle('table-client-hidden', !text.includes(q));
        });
    };

    document.addEventListener('input', (e) => {
        const searchInput = e.target.closest('.data-table-search');
        if (searchInput) {
            debouncedSearchFilter(searchInput);
        }
    });

    document.addEventListener('change', (e) => {
        const target = e.target;
        const container = target.closest('[data-custom-select]') || target.closest('.data-table-sort-select')?.closest('.data-table-container');
        if (!container) return;

        const isCustom = container.hasAttribute('data-custom-select');
        const sortSelectName = isCustom ? container.dataset.selectName : '';
        const isSortSelect = sortSelectName === 'table_sort' || target.classList.contains('data-table-sort-select');

        if (isSortSelect) {
            const val = target.value;
            if (!val) return;
            const parts = val.split('_');
            const dir = parts.pop();
            const key = parts.join('_');

            const tableContainer = container.closest('.data-table-container');
            if (!tableContainer) return;
            const table = tableContainer.querySelector('table');
            if (!table) return;
            const th = table.querySelector(`[data-sort-key="${key}"]`);
            if (th) {
                th.dataset.sortDir = dir === 'asc' ? 'desc' : 'asc';
                th.click();
            }
            return;
        }

        const customSel = target.closest('[data-custom-select]');
        const selectName = customSel ? customSel.dataset.selectName : (target.name || '');
        const isPerPageSelect = selectName === 'per_page' || target.hasAttribute('data-per-page-select') || target.classList.contains('data-per-page-select-field');

        if (selectName === 'mobile_card_cols') {
            let cols = target.value;
            if (customSel) {
                const valArr = JSON.parse(customSel.dataset.selectValue || '[]');
                cols = valArr[0] || cols;
            }
            if (!cols) return;
            const currentSaved = localStorage.getItem('mobile_card_cols');
            if (currentSaved !== cols) {
                localStorage.setItem('mobile_card_cols', cols);
                applyMobileCardCols(cols);
            }
            return;
        }

        if (selectName === 'table_export') {
            let format = target.value;
            if (customSel) {
                const valArr = JSON.parse(customSel.dataset.selectValue || '[]');
                format = valArr[0] || format;
            }
            if (!format) return;

            const exportContainer = customSel ? customSel.closest('.data-table-container') : target.closest('.data-table-container');
            if (exportContainer && typeof window.exportTableData === 'function') {
                window.exportTableData(exportContainer, format);
            }

            if (customSel) {
                customSel.dataset.selectValue = '[]';
                if (typeof window.syncCustomSelect === 'function') {
                    window.syncCustomSelect(customSel, true);
                }
            }
            return;
        }

        if (isPerPageSelect) {
            let newPerPage = target.value;
            if (customSel) {
                const valArr = JSON.parse(customSel.dataset.selectValue || '[]');
                newPerPage = valArr[0] || newPerPage;
            }
            if (!newPerPage) return;

            const url = new URL(window.location.href);
            url.searchParams.set('per_page', newPerPage);
            url.searchParams.set('page', '1');
            if (window.AdminSpaNavigation && typeof window.AdminSpaNavigation.visit === 'function') {
                window.AdminSpaNavigation.visit(url.toString());
            } else {
                window.location.href = url.toString();
            }
        }
    });

    let isApplyingCardCols = false;
    function applyMobileCardCols(cols) {
        if (isApplyingCardCols) return;
        isApplyingCardCols = true;
        try {
            const cardsBodies = document.querySelectorAll('[data-table-body="cards"], [data-table-view="cards"]');
            cardsBodies.forEach(body => {
                if (cols === '2') {
                    body.classList.remove('grid-cols-1');
                    body.classList.add('grid-cols-2');
                } else {
                    body.classList.remove('grid-cols-2');
                    body.classList.add('grid-cols-1');
                }
                body.setAttribute('data-mobile-cols', cols);
            });

            document.querySelectorAll('.data-mobile-card-cols-field').forEach(container => {
                if (container.hasAttribute('data-custom-select')) {
                    const currentVal = JSON.parse(container.dataset.selectValue || '[]');
                    if (currentVal[0] !== cols) {
                        container.dataset.selectValue = JSON.stringify([cols]);
                        if (typeof window.syncCustomSelect === 'function') {
                            window.syncCustomSelect(container, true);
                        }
                    }
                }
            });
        } finally {
            isApplyingCardCols = false;
        }
    }

    const savedCardCols = localStorage.getItem('mobile_card_cols') || '1';
    applyMobileCardCols(savedCardCols);

    document.addEventListener('click', (e) => {
        const pageBtn = e.target.closest('[data-page-btn]');
        if (pageBtn) {
            e.preventDefault();
            const targetPage = pageBtn.dataset.pageBtn;
            if (!targetPage) return;

            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            if (window.AdminSpaNavigation && typeof window.AdminSpaNavigation.visit === 'function') {
                window.AdminSpaNavigation.visit(url.toString());
            } else {
                window.location.href = url.toString();
            }
            return;
        }

        const toggleBtn = e.target.closest('[data-table-view-toggle]');
        if (!toggleBtn) return;
        if (toggleBtn.closest('[data-custom-select]')) return;
        const container = toggleBtn.closest('.data-table-container');
        if (!container) return;

        const mode = toggleBtn.dataset.tableViewToggle;
        if (isMobileDevice()) {
            container.setAttribute('data-user-switched-mobile-view', 'true');
        } else {
            container.setAttribute('data-desktop-view', mode);
        }
        setTableViewMode(container, mode);
    });

    function setTableViewMode(container, mode) {
        if (!container) return;
        const tableView = container.querySelector('[data-table-view="table"]');
        const cardsView = container.querySelector('[data-table-view="cards"]');

        if (mode === 'table') {
            if (tableView) tableView.classList.remove('hidden');
            if (cardsView) cardsView.classList.add('hidden');
        } else {
            if (tableView) tableView.classList.add('hidden');
            if (cardsView) cardsView.classList.remove('hidden');
        }

        container.setAttribute('data-table-view-mode', mode);

        container.querySelectorAll('[data-table-view-toggle]').forEach(btn => {
            const isActive = btn.dataset.tableViewToggle === mode;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            if (isActive) {
                btn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5 cursor-pointer border-0';
            } else {
                btn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5 cursor-pointer border-0';
            }
        });
    }

    const permSearch = document.querySelector('[data-permission-search]');
    if (permSearch) {
        permSearch.addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase().trim();
            document.querySelectorAll('[data-perm-item]').forEach(item => {
                const label = item.dataset.permItem || '';
                item.classList.toggle('permission-filter-hidden', !label.includes(q));
            });
        });
    }

    document.querySelectorAll('.custom-checkbox').forEach(cb => {
        cb.addEventListener('change', () => {
            const wrapper = cb.closest('.checkbox-wrapper');
            if (!wrapper) return;
            if (cb.checked) {
                wrapper.classList.add('border-brand-600/50', 'bg-brand-600/5');
                wrapper.classList.remove('border-dark-border');
            } else {
                wrapper.classList.remove('border-brand-600/50', 'bg-brand-600/5');
                wrapper.classList.add('border-dark-border');
            }
        });
    });

    function createCustomSelectOptionContent(iconName, label) {
        if (window.createCustomSelectOptionContent) {
            return window.createCustomSelectOptionContent(iconName, label);
        }
        const wrapper = document.createElement('span');
        wrapper.className = 'flex items-center gap-2 truncate';
        const labelElement = document.createElement('span');
        labelElement.textContent = label;
        wrapper.appendChild(labelElement);
        return wrapper;
    }

    const applyThemeAccent = (accent) => {
        if (window.applyThemeAccent) {
            window.applyThemeAccent(accent);
            return;
        }
        const root = document.documentElement;
        const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
        const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
        availableAccents.forEach(value => root.classList.remove(`accent-${value}`));
        root.classList.add(`accent-${safeAccent}`);
        root.dataset.themeAccent = safeAccent;
        localStorage.setItem('admin_theme_accent', safeAccent);
    };

    window.AppNotify = {
        getSwal: function(isToast = false) {
            if (typeof Swal === 'undefined') return null;
            const lang = document.querySelector('[data-swal-config]')?.dataset || {};

            if (isToast) {
                return Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    customClass: {
                        popup: 'bg-dark-surface border border-dark-border text-white rounded-2xl shadow-2xl backdrop-blur-xl p-4 font-sans flex items-center gap-3',
                        title: 'text-white font-bold text-sm m-0',
                        htmlContainer: 'text-dark-muted text-xs m-0 mt-0.5'
                    },
                    buttonsStyling: false,
                    background: '#0d0e12',
                    color: '#ffffff'
                });
            }

            return Swal.mixin({
                confirmButtonText: lang.swalOk || '',
                cancelButtonText: lang.swalCancel || '',
                customClass: {
                    popup: 'bg-dark-surface border border-dark-border text-white rounded-2xl shadow-2xl backdrop-blur-xl p-6 font-sans',
                    title: 'text-white font-extrabold text-xl tracking-tight mb-2',
                    htmlContainer: 'text-dark-muted text-sm leading-relaxed mb-4',
                    confirmButton: 'px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-lg shadow-brand-600/30 transition-all mx-1.5 cursor-pointer border-0 outline-none focus:outline-none',
                    cancelButton: 'px-6 py-2.5 rounded-xl bg-dark-bg hover:bg-dark-hover border border-dark-border text-dark-muted hover:text-white font-bold text-xs transition-all mx-1.5 cursor-pointer border-0 outline-none focus:outline-none'
                },
                buttonsStyling: false,
                background: '#0d0e12',
                color: '#ffffff'
            });
        },

        ['alert']: function(options = {}) {
            const isToast = !!options.toast;
            const swal = this.getSwal(isToast);
            if (!swal) {
                if (options.text) console.error(options.text);
                return Promise.resolve({ isConfirmed: true });
            }

            const lang = document.querySelector('[data-swal-config]')?.dataset || {};
            const defaults = isToast ? {
                icon: 'info',
                title: lang.swalInfo || '',
                text: '',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            } : {
                icon: 'info',
                title: lang.swalInfo || '',
                text: '',
                confirmButtonText: options.confirmButtonText || lang.swalOk || '',
                showConfirmButton: true
            };

            return swal.fire(Object.assign({}, defaults, options));
        },

        success: function(text, title = '', options = {}) {
            return this['alert'](Object.assign({ icon: 'success', title: title || uiText.swalSuccess || '', text: text }, options));
        },

        error: function(text, title = '', options = {}) {
            return this['alert'](Object.assign({ icon: 'error', title: title || uiText.swalError || '', text: text }, options));
        },

        warning: function(text, title = '', options = {}) {
            return this['alert'](Object.assign({ icon: 'warning', title: title || uiText.swalWarning || '', text: text }, options));
        },

        info: function(text, title = '', options = {}) {
            return this['alert'](Object.assign({ icon: 'info', title: title || uiText.swalInfo || '', text: text }, options));
        },

        toast: function(text, icon = 'success', title = '') {
            return this['alert']({ text, icon, title, toast: true });
        },

        toastSuccess: function(text, title = '') {
            return this.toast(text, 'success', title);
        },

        toastError: function(text, title = '') {
            return this.toast(text, 'error', title);
        },

        ['confirm']: function(options = {}) {
            const swal = this.getSwal(false);
            if (!swal) {
                return Promise.resolve({ isConfirmed: true });
            }

            const lang = document.querySelector('[data-swal-config]')?.dataset || {};
            const defaults = {
                icon: 'warning',
                title: lang.swalWarning || '',
                text: '',
                showCancelButton: true,
                confirmButtonText: options.confirmButtonText || lang.swalConfirmYes || lang.swalOk || '',
                cancelButtonText: options.cancelButtonText || lang.swalConfirmNo || lang.swalCancel || '',
                focusCancel: true
            };

            return swal.fire(Object.assign({}, defaults, options));
        }
    };

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-swal]');
        if (!form) return;

        if (form.dataset.swalBypassed === 'true') {
            delete form.dataset.swalBypassed;
            return;
        }

        e.preventDefault();

        const title = form.dataset.swalTitle || uiText.swalWarning || '';
        const text = form.dataset.swalText || '';
        const icon = form.dataset.swalIcon || 'warning';
        const confirmText = form.dataset.swalConfirmText || uiText.swalConfirmYes || '';
        const cancelText = form.dataset.swalCancelText || uiText.swalConfirmNo || '';

        const endpoint = form.dataset.endpoint || form.action;
        const method = (form.dataset.method || form.method || 'POST').toUpperCase();
        const csrf = form.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        window.AppNotify['confirm']({
            title: title,
            text: text,
            icon: icon,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText
        }).then(result => {
            if (result.isConfirmed) {
                form.action = endpoint;
                if (method === 'GET' || method === 'POST') {
                    form.method = method;
                } else {
                    form.method = 'POST';
                    let methodInput = form.querySelector('input[name="_method"]');
                    if (!methodInput) {
                        methodInput = document.createElement('input');
                        methodInput.type = 'hidden';
                        methodInput.name = '_method';
                        form.appendChild(methodInput);
                    }
                    methodInput.value = method;
                }
                let csrfInput = form.querySelector('input[name="_token"]');
                if (!csrfInput) {
                    csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    form.appendChild(csrfInput);
                }
                csrfInput.value = csrf;
                form.dataset.swalBypassed = 'true';
                form.submit();
            }
        });
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-tab-target]');
        if (!btn) return;
        const targetId = btn.getAttribute('data-tab-target');
        const container = btn.closest('.space-y-6') || document;
        const tabButtons = container.querySelectorAll('[data-tab-target]');
        const tabPanels = container.querySelectorAll('[id^="tab-panel-"]');

        tabButtons.forEach(b => {
            if (b.getAttribute('data-tab-target') === targetId) {
                b.classList.add('bg-brand-600', 'text-white', 'font-semibold', 'shadow-md', 'shadow-brand-600/20', 'active-tab');
                b.classList.remove('text-dark-muted', 'hover:text-white', 'hover:bg-dark-bg/60');
            } else {
                b.classList.remove('bg-brand-600', 'text-white', 'font-semibold', 'shadow-md', 'shadow-brand-600/20', 'active-tab');
                b.classList.add('text-dark-muted', 'hover:text-white', 'hover:bg-dark-bg/60');
            }
        });

        tabPanels.forEach(panel => {
            if (panel.id === 'tab-panel-' + targetId) {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
            }
        });

        if (history.pushState) {
            history.pushState(null, null, '#' + targetId);
        }
    });

    const initialHash = window.location.hash.replace('#', '');
    if (initialHash) {
        const initialBtn = document.querySelector(`[data-tab-target="${initialHash}"]`);
        if (initialBtn) initialBtn.click();
    }

    const processAdminSwalAlerts = () => {
        document.querySelectorAll('[data-swal-type]').forEach(el => {
            const type = el.getAttribute('data-swal-type') || 'info';
            const text = el.getAttribute('data-swal-text') || '';
            if (text && typeof window.showAdminToast === 'function') {
                window.showAdminToast(text, type);
            }
            el.remove();
        });
    };

    processAdminSwalAlerts();
    document.addEventListener('admin:pageReady', processAdminSwalAlerts);

});
