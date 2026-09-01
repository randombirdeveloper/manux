document.addEventListener('DOMContentLoaded', () => {
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const interpolate = (template, values) => Object.entries(values).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    const safeInternalUrl = (value) => {
        try {
            const parsed = new URL(String(value ?? ''), window.location.origin);
            return parsed.origin === window.location.origin ? parsed.href : '';
        } catch {
            return '';
        }
    };
    const sidebar = document.getElementById('sidebar');
    const sidebarToggleHeader = document.getElementById('sidebar-toggle-header');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    const isMobileDevice = () => window.innerWidth < 768;

    const openMobileSidebar = () => {
        if (!sidebar) return;
        sidebar.setAttribute('data-mobile-open', 'true');
        if (sidebarOverlay) {
            sidebarOverlay.setAttribute('data-mobile-overlay', 'true');
        }
        document.body.style.overflow = 'hidden';
    };

    const closeMobileSidebar = () => {
        if (!sidebar) return;
        sidebar.removeAttribute('data-mobile-open');
        if (sidebarOverlay) {
            sidebarOverlay.removeAttribute('data-mobile-overlay');
        }
        document.body.style.overflow = '';
    };

    const SIDEBAR_STATES = ['expanded', 'compact', 'hidden'];

    const applySidebarState = (state) => {
        if (!sidebar) return;
        sidebar.setAttribute('data-sidebar-state', state);
        localStorage.setItem('sidebar_state', state);
    };

    const cycleSidebarState = (e) => {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        if (!sidebar) return;

        if (isMobileDevice()) {
            if (sidebar.hasAttribute('data-mobile-open')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        } else {
            const current = sidebar.getAttribute('data-sidebar-state') || 'expanded';
            const idx = SIDEBAR_STATES.indexOf(current);
            const next = SIDEBAR_STATES[(idx + 1) % SIDEBAR_STATES.length];
            applySidebarState(next);
        }
    };

    if (sidebarToggleHeader) {
        sidebarToggleHeader.addEventListener('click', cycleSidebarState);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('click', (e) => {
        const closeMobileBtn = e.target.closest('#sidebar-close-mobile');
        if (closeMobileBtn) {
            closeMobileSidebar();
            return;
        }

        if (isMobileDevice() && sidebar && sidebar.hasAttribute('data-mobile-open')) {
            const sidebarLink = e.target.closest('#sidebar nav a:not([data-sidebar-dropdown])');
            if (sidebarLink) {
                closeMobileSidebar();
            }
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobileDevice() && sidebar?.hasAttribute('data-mobile-open')) {
            closeMobileSidebar();
        }
    });

    const savedSidebarState = localStorage.getItem('sidebar_state');
    if (sidebar) {
        applySidebarState(savedSidebarState || 'expanded');
    }

    document.addEventListener('click', (e) => {
        const langBtn = e.target.closest('#header-language-toggle');
        if (langBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = langBtn.closest('#header-language-container') || langBtn.parentElement;
            const langDropdown = container?.querySelector('#header-language-dropdown');
            document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-user-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (langDropdown) langDropdown.classList.toggle('hidden');
            return;
        }
        // close lang dropdown on outside click
        if (!e.target.closest('#header-language-container')) {
            document.querySelectorAll('#header-language-dropdown').forEach(d => d.classList.add('hidden'));
        }

        const sidebarBtn = e.target.closest('[data-sidebar-dropdown]');
        if (sidebarBtn) {
            e.preventDefault();
            e.stopPropagation();
            const targetId = sidebarBtn.getAttribute('data-sidebar-dropdown');
            if (targetId) {
                const submenu = document.getElementById(targetId);
                const chevron = sidebarBtn.querySelector('[data-sidebar-chevron]');
                if (submenu) submenu.classList.toggle('hidden');
                if (chevron) chevron.classList.toggle('rotate-180');
            }
            return;
        }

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
                const icon = h.querySelector('.sort-icon');
                if (icon) icon.className = 'sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-[10px]';
            });

            th.dataset.sortDir = newDir;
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

    document.addEventListener('input', (e) => {
        const searchInput = e.target.closest('.data-table-search');
        if (!searchInput) return;
        const container = searchInput.closest('.data-table-container');
        if (!container) return;

        const q = searchInput.value.toLowerCase().trim();
        container.querySelectorAll('[data-table-row], [data-table-card]').forEach(item => {
            const text = (item.dataset.searchText || '').toLowerCase();
            item.style.display = text.includes(q) ? '' : 'none';
        });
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

            applyMobileCardCols(cols);
            localStorage.setItem('mobile_card_cols', cols);
            return;
        }

        if (selectName === 'table_export') {
            let format = target.value;
            if (customSel) {
                const valArr = JSON.parse(customSel.dataset.selectValue || '[]');
                format = valArr[0] || format;
            }
            if (!format) return;

            const container = customSel ? customSel.closest('.data-table-container') : target.closest('.data-table-container');
            if (container) {
                exportTableData(container, format);
            }

            if (customSel) {
                customSel.dataset.selectValue = '[]';
                if (typeof syncCustomSelect === 'function') {
                    syncCustomSelect(customSel);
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
            window.location.href = url.toString();
        }
    });

    function applyMobileCardCols(cols) {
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
                container.dataset.selectValue = JSON.stringify([cols]);
                if (typeof syncCustomSelect === 'function') {
                    syncCustomSelect(container);
                }
            }
        });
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
            window.location.href = url.toString();
            return;
        }
        const exportToggle = e.target.closest('[data-table-export-toggle]');
        if (exportToggle) {
            e.stopPropagation();
            const container = exportToggle.closest('[data-table-export-container]');
            const dropdown = container?.querySelector('[data-table-export-dropdown]');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
            return;
        }

        const exportBtn = e.target.closest('[data-table-export]');
        if (exportBtn) {
            e.stopPropagation();
            const format = exportBtn.dataset.tableExport;
            const container = exportBtn.closest('.data-table-container');
            const dropdown = exportBtn.closest('[data-table-export-dropdown]');
            if (dropdown) dropdown.classList.add('hidden');

            if (!container) return;
            exportTableData(container, format);
            return;
        }

        if (!e.target.closest('[data-table-export-container]')) {
            document.querySelectorAll('[data-table-export-dropdown]').forEach(dd => dd.classList.add('hidden'));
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
            if (btn.dataset.tableViewToggle === mode) {
                btn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5 cursor-pointer border-0';
            } else {
                btn.className = 'px-3.5 py-2 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5 cursor-pointer border-0';
            }
        });

        // Show column selector only when cards view is active
        container.querySelectorAll('.data-card-cols-container').forEach(el => {
            if (mode === 'cards') {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
    }

    function autoCheckResponsiveTableView() {
        const isSmallScreen = window.innerWidth < 768;
        document.querySelectorAll('.data-table-container').forEach(container => {
            if (isSmallScreen) {
                if (!container.hasAttribute('data-user-switched-mobile-view')) {
                    setTableViewMode(container, 'cards');
                }
            } else {
                const desktopViewMode = container.getAttribute('data-desktop-view') || 'table';
                setTableViewMode(container, desktopViewMode);
            }
        });
    }

    autoCheckResponsiveTableView();

    window.addEventListener('resize', () => {
        if (!isMobileDevice() && sidebar?.hasAttribute('data-mobile-open')) {
            closeMobileSidebar();
        }
        autoCheckResponsiveTableView();
    });

    document.addEventListener('click', (e) => {
        const custToggle = e.target.closest('[data-theme-customizer-toggle]');
        if (custToggle) {
            e.preventDefault();
            e.stopPropagation();
            const panel = document.querySelector('[data-theme-customizer-panel]');
            if (panel) panel.classList.toggle('hidden');
            return;
        }

        const custClose = e.target.closest('[data-theme-customizer-close]');
        if (custClose) {
            e.preventDefault();
            e.stopPropagation();
            const panel = document.querySelector('[data-theme-customizer-panel]');
            if (panel) panel.classList.add('hidden');
            return;
        }

        const modeBtn = e.target.closest('[data-theme-mode]');
        if (modeBtn) {
            applyThemeMode(modeBtn.dataset.themeMode);
            return;
        }

        const navModeBtn = e.target.closest('[data-nav-mode]');
        if (navModeBtn) {
            applyNavMode(navModeBtn.dataset.navMode);
            return;
        }

        const accentBtn = e.target.closest('[data-theme-accent]');
        if (accentBtn) {
            applyThemeAccent(accentBtn.dataset.themeAccent);
            return;
        }

        const resetBtn = e.target.closest('[data-theme-reset]');
        if (resetBtn) {
            applyThemeMode('dark');
            applyThemeAccent('crimson');
            applyNavMode('sidebar');
            return;
        }

        if (!e.target.closest('[data-theme-customizer-panel]') && !e.target.closest('[data-theme-customizer-toggle]')) {
            const panel = document.querySelector('[data-theme-customizer-panel]');
            if (panel && !panel.classList.contains('hidden')) {
                panel.classList.add('hidden');
            }
        }
    });

    const accentColors = {
        crimson: {
            dark: { primary: '#eb1536', hover: '#d0102d', mutedBg: 'rgba(235, 21, 54, 0.15)', border: 'rgba(235, 21, 54, 0.4)', shadow: 'rgba(235, 21, 54, 0.3)', ring: 'rgba(235, 21, 54, 0.2)' },
            light: { primary: '#dc2626', hover: '#b91c1c', mutedBg: 'rgba(220, 38, 38, 0.12)', border: 'rgba(220, 38, 38, 0.35)', shadow: 'rgba(220, 38, 38, 0.25)', ring: 'rgba(220, 38, 38, 0.2)' }
        },
        emerald: {
            dark: { primary: '#10b981', hover: '#059669', mutedBg: 'rgba(16, 185, 129, 0.15)', border: 'rgba(16, 185, 129, 0.4)', shadow: 'rgba(16, 185, 129, 0.3)', ring: 'rgba(16, 185, 129, 0.2)' },
            light: { primary: '#059669', hover: '#047857', mutedBg: 'rgba(5, 150, 105, 0.12)', border: 'rgba(5, 150, 105, 0.35)', shadow: 'rgba(5, 150, 105, 0.25)', ring: 'rgba(5, 150, 105, 0.2)' }
        },
        indigo: {
            dark: { primary: '#6366f1', hover: '#4f46e5', mutedBg: 'rgba(99, 102, 241, 0.15)', border: 'rgba(99, 102, 241, 0.4)', shadow: 'rgba(99, 102, 241, 0.3)', ring: 'rgba(99, 102, 241, 0.2)' },
            light: { primary: '#2563eb', hover: '#1d4ed8', mutedBg: 'rgba(37, 99, 235, 0.12)', border: 'rgba(37, 99, 235, 0.35)', shadow: 'rgba(37, 99, 235, 0.25)', ring: 'rgba(37, 99, 235, 0.2)' }
        },
        amber: {
            dark: { primary: '#f59e0b', hover: '#d97706', mutedBg: 'rgba(245, 158, 11, 0.15)', border: 'rgba(245, 158, 11, 0.4)', shadow: 'rgba(245, 158, 11, 0.3)', ring: 'rgba(245, 158, 11, 0.2)' },
            light: { primary: '#d97706', hover: '#b45309', mutedBg: 'rgba(217, 119, 6, 0.12)', border: 'rgba(217, 119, 6, 0.35)', shadow: 'rgba(217, 119, 6, 0.25)', ring: 'rgba(217, 119, 6, 0.2)' }
        }
    };

    const applyThemeAccent = (accent, mode) => {
        const currentMode = mode || (document.documentElement.classList.contains('light') ? 'light' : 'dark');
        const accentEntry = accentColors[accent] || accentColors.crimson;
        const pal = accentEntry[currentMode] || accentEntry.dark;
        const root = document.documentElement;

        root.style.setProperty('--brand-primary', pal.primary);
        root.style.setProperty('--brand-hover', pal.hover);
        root.style.setProperty('--brand-muted-bg', pal.mutedBg);
        root.style.setProperty('--brand-border', pal.border);
        root.style.setProperty('--brand-shadow', pal.shadow);
        root.style.setProperty('--brand-ring', pal.ring);

        localStorage.setItem('theme_accent', accent);

        document.querySelectorAll('[data-theme-accent]').forEach(btn => {
            const check = btn.querySelector('.check-icon');
            if (btn.dataset.themeAccent === accent) {
                btn.classList.add('ring-2', 'ring-white');
                if (check) check.classList.remove('opacity-0');
            } else {
                btn.classList.remove('ring-2', 'ring-white');
                if (check) check.classList.add('opacity-0');
            }
        });
    };

    const applyThemeMode = (mode) => {
        const root = document.documentElement;
        root.classList.add('disable-transitions');

        if (mode === 'light') {
            root.classList.remove('dark');
            root.classList.add('light');
        } else {
            root.classList.remove('light');
            root.classList.add('dark');
        }
        localStorage.setItem('theme_mode', mode);

        document.querySelectorAll('[data-theme-mode]').forEach(btn => {
            if (btn.dataset.themeMode === mode) {
                btn.classList.add('border-brand-600', 'bg-brand-600/10');
            } else {
                btn.classList.remove('border-brand-600', 'bg-brand-600/10');
            }
        });

        let currentAccent = localStorage.getItem('theme_accent') || (mode === 'light' ? 'indigo' : 'crimson');
        applyThemeAccent(currentAccent, mode);

        window.getComputedStyle(root).opacity;
        setTimeout(() => {
            root.classList.remove('disable-transitions');
        }, 15);
    };

    const applyNavMode = (mode) => {
        localStorage.setItem('admin_nav_mode', mode);
        if (typeof window.applyNavMode === 'function') {
            window.applyNavMode(mode);
        }

        document.querySelectorAll('[data-nav-mode]').forEach(btn => {
            if (btn.dataset.navMode === mode) {
                btn.classList.add('border-brand-600', 'bg-brand-600/15', 'text-brand-400');
                btn.classList.remove('border-dark-border', 'bg-dark-bg', 'text-white');
            } else {
                btn.classList.remove('border-brand-600', 'bg-brand-600/15', 'text-brand-400');
                btn.classList.add('border-dark-border', 'bg-dark-bg', 'text-white');
            }
        });
    };

    const savedMode = localStorage.getItem('theme_mode') || 'dark';
    const savedAccent = localStorage.getItem('theme_accent') || (savedMode === 'light' ? 'indigo' : 'crimson');
    const savedNavMode = localStorage.getItem('admin_nav_mode') || 'sidebar';
    applyThemeMode(savedMode);
    applyThemeAccent(savedAccent, savedMode);
    applyNavMode(savedNavMode);

    document.querySelectorAll('[data-accordion-toggle]').forEach(header => {
        header.addEventListener('click', (e) => {
            if (e.target.closest('[data-group-toggle]')) return;
            const targetId = header.dataset.accordionToggle;
            const content = document.getElementById(targetId);
            const chevron = header.querySelector('[data-chevron]');
            if (content) content.classList.toggle('hidden');
            if (chevron) chevron.classList.toggle('rotate-180');
        });
    });

    document.querySelectorAll('[data-group-toggle]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const groupEl = btn.closest('[data-permission-group]');
            if (!groupEl) return;
            const checkboxes = groupEl.querySelectorAll('[data-perm-checkbox]');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => {
                cb.checked = !allChecked;
                cb.dispatchEvent(new Event('change'));
            });
        });
    });

    const selectAll = document.querySelector('[data-action="select-all"]');
    const deselectAll = document.querySelector('[data-action="deselect-all"]');
    if (selectAll) {
        selectAll.addEventListener('click', () => {
            document.querySelectorAll('[data-perm-checkbox]').forEach(cb => {
                cb.checked = true;
                cb.dispatchEvent(new Event('change'));
            });
        });
    }
    if (deselectAll) {
        deselectAll.addEventListener('click', () => {
            document.querySelectorAll('[data-perm-checkbox]').forEach(cb => {
                cb.checked = false;
                cb.dispatchEvent(new Event('change'));
            });
        });
    }

    const permSearch = document.querySelector('[data-permission-search]');
    if (permSearch) {
        permSearch.addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase().trim();
            document.querySelectorAll('[data-perm-item]').forEach(item => {
                const label = item.dataset.permItem || '';
                item.style.display = label.includes(q) ? 'flex' : 'none';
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


    function closeAllCustomSelects(except) {
        document.querySelectorAll('[data-custom-select]').forEach(container => {
            if (container === except) return;
            const dropdown = container.querySelector('[data-select-dropdown]');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                dropdown.classList.add('hidden');
                container.classList.remove('custom-select-open');
            }
        });
    }

    function syncCustomSelect(container) {
        const isMultiple = container.dataset.selectMultiple === 'true';
        const selectName = container.dataset.selectName;
        const inputName = isMultiple ? selectName + '[]' : selectName;
        const selectedValues = JSON.parse(container.dataset.selectValue || '[]');

        let firstInp = null;
        container.querySelectorAll('[data-select-hidden-input]').forEach(el => el.remove());
        if (isMultiple) {
            selectedValues.forEach(v => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = inputName;
                inp.value = v;
                inp.dataset.selectHiddenInput = '';
                container.insertBefore(inp, container.firstChild);
                if (!firstInp) firstInp = inp;
            });
        } else {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = inputName;
            inp.value = selectedValues[0] || '';
            inp.dataset.selectHiddenInput = '';
            container.insertBefore(inp, container.firstChild);
            firstInp = inp;
        }

        if (firstInp) {
            firstInp.dispatchEvent(new Event('change', { bubbles: true }));
        }

        container.querySelectorAll('[data-select-option]').forEach(opt => {
            const v = opt.dataset.optionValue;
            const isActive = selectedValues.includes(v);
            const check = opt.querySelector('[data-select-check]');
            if (isActive) {
                opt.classList.add('custom-select-option-active');
                if (check) check.classList.remove('opacity-0');
                if (check) check.classList.add('opacity-100');
            } else {
                opt.classList.remove('custom-select-option-active');
                if (check) check.classList.add('opacity-0');
                if (check) check.classList.remove('opacity-100');
            }
        });

        const display = container.querySelector('[data-select-display]');
        const trigger = container.querySelector('[data-select-trigger]');
        if (!display) return;

        if (isMultiple) {
            if (selectedValues.length === 0) {
                display.textContent = uiText.selectPlaceholder || '';
                display.className = 'flex-1 truncate';
                trigger.classList.add('text-dark-muted');
                trigger.classList.remove('text-white');
            } else {
                display.className = 'flex flex-wrap gap-1.5 flex-1 min-w-0';
                let tagsHtml = '';
                selectedValues.forEach(v => {
                    const opt = container.querySelector(`[data-option-value="${v}"]`);
                    const label = opt ? opt.dataset.optionLabel : v;
                    tagsHtml += `<span class='custom-select-tag inline-flex items-center gap-1 bg-brand-600/15 border border-brand-600/40 text-brand-400 text-[11px] font-semibold px-2 py-0.5 rounded-lg'>${escapeHtml(label)}<span class='custom-select-tag-remove cursor-pointer hover:text-white' data-tag-remove='${escapeHtml(v)}'>&times;</span></span>`;
                });
                display.innerHTML = tagsHtml;
                trigger.classList.remove('text-dark-muted');
                trigger.classList.add('text-white');
            }
        } else {
            if (selectedValues.length === 0) {
                display.textContent = uiText.selectPlaceholder || '';
                trigger.classList.add('text-dark-muted');
                trigger.classList.remove('text-white');
            } else {
                const opt = container.querySelector(`[data-option-value="${selectedValues[0]}"]`);
                if (opt) {
                    const iconHtml = opt.dataset.optionIconHtml || '';
                    const label = opt.dataset.optionLabel || selectedValues[0];
                    if (iconHtml) {
                        display.innerHTML = `<span class="flex items-center gap-2">${iconHtml}<span>${escapeHtml(label)}</span></span>`;
                    } else {
                        display.textContent = label;
                    }
                } else {
                    display.textContent = selectedValues[0];
                }
                trigger.classList.remove('text-dark-muted');
                trigger.classList.add('text-white');
            }
        }

        const countEl = container.querySelector('[data-select-count]');
        if (countEl) {
            countEl.textContent = interpolate(uiText.selectedTemplate, { count: selectedValues.length });
        }
    }

    document.addEventListener('click', (e) => {
        const tagRemove = e.target.closest('[data-tag-remove]');
        if (tagRemove) {
            e.stopPropagation();
            const container = tagRemove.closest('[data-custom-select]');
            if (!container) return;
            const removeVal = tagRemove.dataset.tagRemove;
            let selected = JSON.parse(container.dataset.selectValue || '[]');
            selected = selected.filter(v => v !== removeVal);
            container.dataset.selectValue = JSON.stringify(selected);
            syncCustomSelect(container);
            return;
        }

        const trigger = e.target.closest('[data-select-trigger]');
        if (trigger) {
            e.stopPropagation();
            const container = trigger.closest('[data-custom-select]');
            if (!container) return;
            const dropdown = container.querySelector('[data-select-dropdown]');
            if (!dropdown) return;

            const wasOpen = !dropdown.classList.contains('hidden');
            closeAllCustomSelects(container);

            if (wasOpen) {
                dropdown.classList.add('hidden');
                container.classList.remove('custom-select-open');
            } else {
                dropdown.classList.remove('hidden');
                container.classList.add('custom-select-open');
                const searchInput = dropdown.querySelector('[data-select-search]');
                if (searchInput) {
                    searchInput.value = '';
                    filterCustomSelectOptions(searchInput);
                    setTimeout(() => searchInput.focus(), 50);
                }
            }
            return;
        }

        const optionEl = e.target.closest('[data-select-option]');
        if (optionEl) {
            e.stopPropagation();
            const container = optionEl.closest('[data-custom-select]');
            if (!container) return;
            const isMultiple = container.dataset.selectMultiple === 'true';
            const val = optionEl.dataset.optionValue;
            let selected = JSON.parse(container.dataset.selectValue || '[]');

            if (isMultiple) {
                if (selected.includes(val)) {
                    selected = selected.filter(v => v !== val);
                } else {
                    selected.push(val);
                }
            } else {
                selected = [val];
                const dropdown = container.querySelector('[data-select-dropdown]');
                if (dropdown) dropdown.classList.add('hidden');
                container.classList.remove('custom-select-open');
            }

            container.dataset.selectValue = JSON.stringify(selected);
            syncCustomSelect(container);
            return;
        }

        const clearBtn = e.target.closest('[data-select-clear]');
        if (clearBtn) {
            e.stopPropagation();
            const container = clearBtn.closest('[data-custom-select]');
            if (!container) return;
            container.dataset.selectValue = '[]';
            syncCustomSelect(container);
            return;
        }

        if (!e.target.closest('[data-custom-select]')) {
            closeAllCustomSelects(null);
        }
    });

    const trNormalize = (str) => String(str || '')
        .toLowerCase()
        .replace(/İ/g, 'i')
        .replace(/I/g, 'ı')
        .toLocaleLowerCase('tr-TR')
        .replace(/ı/g, 'i')
        .replace(/ğ/g, 'g')
        .replace(/ü/g, 'u')
        .replace(/ş/g, 's')
        .replace(/ö/g, 'o')
        .replace(/ç/g, 'c')
        .trim();

    function filterCustomSelectOptions(searchInput) {
        if (!searchInput) return;
        const container = searchInput.closest('[data-custom-select]');
        if (!container) return;

        const rawQ = searchInput.value || '';
        const qNorm = trNormalize(rawQ);
        let visibleCount = 0;

        container.querySelectorAll('[data-select-option]').forEach(opt => {
            const rawLabel = opt.dataset.optionLabel || opt.textContent || '';
            const labelNorm = trNormalize(rawLabel);

            const matches = qNorm === '' || labelNorm.includes(qNorm);
            if (matches) {
                opt.classList.remove('custom-select-option-hidden');
                opt.style.setProperty('display', '', 'important');
                visibleCount++;
            } else {
                opt.classList.add('custom-select-option-hidden');
                opt.style.setProperty('display', 'none', 'important');
            }
        });

        let noResults = container.querySelector('.custom-select-no-results');
        if (visibleCount === 0) {
            if (!noResults) {
                noResults = document.createElement('div');
                noResults.className = 'custom-select-no-results p-3 text-center text-xs text-dark-muted font-medium';
                noResults.textContent = (typeof uiText !== 'undefined' && uiText.noOptions) ? uiText.noOptions : 'Sonuç bulunamadı';
                const list = container.querySelector('[data-select-options-list]');
                if (list) list.appendChild(noResults);
            }
            noResults.classList.remove('hidden');
            noResults.style.display = 'block';
        } else if (noResults) {
            noResults.classList.add('hidden');
            noResults.style.display = 'none';
        }
    }

    ['input', 'keyup', 'change', 'search'].forEach(evtType => {
        document.addEventListener(evtType, (e) => {
            const searchInput = e.target.closest('[data-select-search]');
            if (searchInput) {
                filterCustomSelectOptions(searchInput);
            }
        });
    });

    function convertNativeSelectsToCustomSelects() {
        document.querySelectorAll('select:not([data-custom-select-converted])').forEach(nativeSelect => {
            if (nativeSelect.closest('[data-custom-select]') || nativeSelect.classList.contains('swal2-select')) return;
            nativeSelect.dataset.customSelectConverted = 'true';

            const isMultiple = nativeSelect.multiple;
            const selectName = nativeSelect.name;
            if (!selectName) return;

            const placeholder = nativeSelect.getAttribute('placeholder') || (typeof uiText !== 'undefined' ? uiText.selectPlaceholder : '') || 'Seçiniz';
            const options = [];
            const selectedValues = [];

            Array.from(nativeSelect.options).forEach(opt => {
                const val = opt.value;
                const label = opt.textContent;
                const iconHtml = opt.getAttribute('data-option-icon-html') || opt.getAttribute('data-icon-html') || (opt.getAttribute('data-icon') ? `<i class="fa-solid ${opt.getAttribute('data-icon')} me-1.5"></i>` : '');
                options.push({ value: val, label: label, iconHtml: iconHtml });
                if (opt.selected) {
                    selectedValues.push(val);
                }
            });

            const container = document.createElement('div');
            container.className = 'custom-select-container relative ' + (nativeSelect.className || '');
            container.dataset.customSelect = '';
            container.dataset.selectMultiple = isMultiple ? 'true' : 'false';
            const isSearchable = nativeSelect.dataset.searchable === 'true' || nativeSelect.hasAttribute('data-searchable') || options.length >= 2;
            container.dataset.selectSearchable = isSearchable ? 'true' : 'false';
            container.dataset.selectOptions = JSON.stringify(options.map(o => ({ value: o.value, label: o.label })));
            container.dataset.selectValue = JSON.stringify(selectedValues);
            container.dataset.selectName = selectName;

            if (isMultiple) {
                selectedValues.forEach(v => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = selectName + '[]';
                    inp.value = v;
                    inp.dataset.selectHiddenInput = '';
                    container.appendChild(inp);
                });
            } else {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = selectName;
                inp.value = selectedValues[0] || '';
                inp.dataset.selectHiddenInput = '';
                container.appendChild(inp);
            }

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'custom-select-trigger appearance-none w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white text-left cursor-pointer focus:border-brand-600 outline-none transition-all flex items-center gap-2 relative';
            trigger.dataset.selectTrigger = '';

            const selectedOpt = options.find(o => selectedValues.includes(o.value)) || options[0];
            const displaySpan = document.createElement('span');
            displaySpan.className = 'flex-1 truncate';
            displaySpan.dataset.selectDisplay = '';
            if (selectedOpt) {
                displaySpan.innerHTML = selectedOpt.iconHtml ? `<span class="flex items-center gap-2 min-w-0 truncate">${selectedOpt.iconHtml}<span class="truncate">${escapeHtml(selectedOpt.label)}</span></span>` : `<span class="truncate">${escapeHtml(selectedOpt.label)}</span>`;
            } else {
                displaySpan.textContent = placeholder;
            }
            trigger.appendChild(displaySpan);

            const chevron = document.createElement('span');
            chevron.className = 'absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron';
            chevron.innerHTML = '<i class="fa-solid fa-chevron-down"></i>';
            trigger.appendChild(chevron);

            container.appendChild(trigger);

            const dropdown = document.createElement('div');
            dropdown.className = 'custom-select-dropdown hidden absolute z-[99999] w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden';
            dropdown.dataset.selectDropdown = '';

            if (isSearchable) {
                const searchBox = document.createElement('div');
                searchBox.className = 'p-2.5 border-b border-dark-border';
                searchBox.innerHTML = `
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" class="w-full bg-dark-bg border border-dark-border rounded-lg pl-9 pr-3 py-2 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all" placeholder="${(typeof uiText !== 'undefined' && uiText.searchPlaceholder) || 'Kategori / Seçenek Ara...'}" data-select-search autocomplete="off">
                    </div>
                `;
                dropdown.appendChild(searchBox);
            }

            const ul = document.createElement('ul');
            ul.className = 'custom-select-options max-h-52 overflow-y-auto py-1';
            ul.dataset.selectOptionsList = '';

            options.forEach(o => {
                const li = document.createElement('li');
                const isSel = selectedValues.includes(o.value);
                li.className = 'custom-select-option ' + (isSel ? 'custom-select-option-active' : '') + ' flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors';
                li.dataset.selectOption = '';
                li.dataset.optionValue = o.value;
                li.dataset.optionLabel = o.label;
                if (o.iconHtml) {
                    li.dataset.optionIconHtml = o.iconHtml;
                }

                const check = isSel ? '<span class="custom-select-check" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>' : '<span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>';
                li.innerHTML = `<span class="flex items-center gap-2 truncate">${o.iconHtml || ''}<span>${escapeHtml(o.label)}</span></span>${check}`;
                ul.appendChild(li);
            });
            dropdown.appendChild(ul);
            container.appendChild(dropdown);

            nativeSelect.style.display = 'none';
            nativeSelect.removeAttribute('name');
            nativeSelect.disabled = true;
            nativeSelect.parentNode.insertBefore(container, nativeSelect);
        });
    }

    convertNativeSelectsToCustomSelects();

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllCustomSelects(null);
        }
    });

    const searchContainer = document.getElementById('global-search-container');
    const searchInput = document.getElementById('global-search-input') || (searchContainer ? searchContainer.querySelector('input[name="q"]') : null);
    const searchResults = document.getElementById('global-search-results');

    let debounceTimer = null;
    let selectedIndex = -1;

    if (searchInput && searchResults) {
        searchResults.classList.add('hidden');
        searchResults.innerHTML = '';

        const handleSearchResetOrHide = () => {
            const query = searchInput.value.trim();
            if (query.length < 2) {
                searchResults.classList.add('hidden');
                searchResults.innerHTML = '';
            }
        };

        searchInput.addEventListener('focus', handleSearchResetOrHide);
        searchInput.addEventListener('click', handleSearchResetOrHide);

        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();

            clearTimeout(debounceTimer);
            selectedIndex = -1;

            if (query.length < 2) {
                searchResults.classList.add('hidden');
                searchResults.innerHTML = '';
                return;
            }

            searchResults.classList.remove('hidden');
            searchResults.innerHTML = `<div class="p-4 text-center text-xs text-dark-muted flex items-center justify-center gap-2"><i class="fa-solid fa-spinner fa-spin text-brand-600"></i><span>${escapeHtml(uiText.searching)}</span></div>`;

            debounceTimer = setTimeout(() => {
                const currentVal = searchInput.value.trim();
                if (currentVal.length < 2) {
                    searchResults.classList.add('hidden');
                    searchResults.innerHTML = '';
                    return;
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const searchUrl = searchContainer?.dataset?.searchUrl || searchInput?.dataset?.searchUrl || '';
                if (!searchUrl) {
                    searchResults.innerHTML = `<div class="p-4 text-center text-xs text-rose-400">${escapeHtml(uiText.searchFailed)}</div>`;
                    return;
                }
                const separator = searchUrl.includes('?') ? '&' : '?';

                fetch(`${searchUrl}${separator}q=${encodeURIComponent(currentVal)}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (searchInput.value.trim().length < 2) {
                        searchResults.classList.add('hidden');
                        searchResults.innerHTML = '';
                        return;
                    }

                    const results = data.results || [];
                    if (results.length === 0) {
                        const noResultText = interpolate(uiText.searchNoResults, { query: currentVal });
                        searchResults.innerHTML = `<div class="p-4 text-center text-xs text-dark-muted">${escapeHtml(noResultText)}</div>`;
                        return;
                    }

                    let html = '<div class="p-2 space-y-1" data-search-list>';
                    results.forEach((item, index) => {
                        html += `
                            <a href="${escapeHtml(safeInternalUrl(item.url))}" class="search-result-item flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-xs transition-colors hover:bg-brand-600/10 group" data-index="${index}">
                                <div class="flex items-center gap-2.5 overflow-hidden flex-1">
                                    <span class="w-7 h-7 rounded-lg bg-brand-600/15 border border-brand-600/30 flex items-center justify-center text-brand-500 text-xs flex-shrink-0 group-hover:bg-brand-600 group-hover:text-white transition-all">
                                        <i class="fa-solid ${escapeHtml(item.icon || 'fa-circle')}"></i>
                                    </span>
                                    <span class="text-white font-medium truncate">${escapeHtml(item.title)}</span>
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-white/5 text-dark-muted group-hover:bg-brand-600/20 group-hover:text-brand-400 flex-shrink-0">
                                    ${escapeHtml(item.type_label)}
                                </span>
                            </a>
                        `;
                    });
                    html += '</div>';
                    searchResults.innerHTML = html;
                })
                .catch(() => {
                    searchResults.innerHTML = `<div class="p-4 text-center text-xs text-rose-400">${escapeHtml(uiText.searchFailed)}</div>`;
                });
            }, 250);
        });

        searchInput.addEventListener('keydown', (e) => {
            const items = searchResults.querySelectorAll('.search-result-item');
            if (searchResults.classList.contains('hidden') || items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = (selectedIndex + 1) % items.length;
                updateKeyboardSelection(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                updateKeyboardSelection(items);
            } else if (e.key === 'Enter' && selectedIndex >= 0) {
                e.preventDefault();
                const targetLink = items[selectedIndex];
                if (targetLink) targetLink.click();
            } else if (e.key === 'Escape') {
                searchResults.classList.add('hidden');
            }
        });

        function updateKeyboardSelection(items) {
            items.forEach((el, idx) => {
                if (idx === selectedIndex) {
                    el.classList.add('active-keyboard-item');
                    el.scrollIntoView({ block: 'nearest' });
                } else {
                    el.classList.remove('active-keyboard-item');
                }
            });
        }

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#global-search-container')) {
                searchResults.classList.add('hidden');
            }
        });
    }

    let privateMessages = [];
    let notifications = [];

    function renderMessages() {
        const lists = document.querySelectorAll('#header-messages-list');
        if (!lists.length) return;
        const unreadCount = privateMessages.filter(m => m.unread).length;

        document.querySelectorAll('#header-messages-badge').forEach(badge => {
            badge.textContent = unreadCount;
            badge.classList.toggle('hidden', unreadCount === 0);
        });

        document.querySelectorAll('#header-messages-unread-count').forEach(txt => {
            txt.textContent = interpolate(uiText.unreadTemplate, { count: unreadCount });
        });

        const html = (!privateMessages || privateMessages.length === 0)
            ? `<div class="p-6 text-center text-xs text-dark-muted"><i class="fa-solid fa-envelope-open text-brand-600 block text-lg mb-2 opacity-80"></i>${escapeHtml(uiText.noMessages)}</div>`
            : privateMessages.slice(0, 5).map(m => `
                <div class="p-3.5 flex items-start gap-3 transition-colors cursor-pointer header-popover-item ${m.unread ? 'unread-item bg-brand-600/5' : ''}" data-msg-id="${m.id}">
                    <div class="w-9 h-9 rounded-full bg-brand-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0 shadow-sm">
                        ${escapeHtml(m.initials || uiText.privateMessageInitials)}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h5 class="text-xs font-semibold text-white m-0 truncate item-title">${escapeHtml(m.sender || uiText.systemSender)}</h5>
                            <span class="text-[10px] text-dark-muted flex-shrink-0">${escapeHtml(m.time || '')}</span>
                        </div>
                        <p class="text-xs text-dark-muted m-0 mt-1 line-clamp-1 item-text">${escapeHtml(m.excerpt || m.title || '')}</p>
                    </div>
                    ${m.unread ? '<span class="w-2 h-2 rounded-full bg-brand-600 flex-shrink-0 mt-1.5"></span>' : ''}
                </div>
            `).join('');

        lists.forEach(msgList => {
            msgList.innerHTML = html;
            msgList.querySelectorAll('[data-msg-id]').forEach(el => {
                el.addEventListener('click', () => {
                    const id = el.dataset.msgId;
                    if (!id) return;
                    const container = el.closest('#header-messages-container') || el.closest('#header-messages-dropdown');
                    const template = container?.dataset?.viewMessageUrl || '/admin/ozel-mesajlar/view/0';
                    const targetUrl = template.includes('/0') ? template.replace(/\/0$/, '/' + id) : (template + '/' + id);
                    window.location.href = targetUrl;
                });
            });
        });
    }

    function renderNotifications() {
        const lists = document.querySelectorAll('#header-notifications-list');
        if (!lists.length) return;
        const unreadCount = notifications.filter(n => n.unread).length;

        document.querySelectorAll('#header-notifications-badge').forEach(badge => {
            badge.textContent = unreadCount;
            badge.classList.toggle('hidden', unreadCount === 0);
        });

        document.querySelectorAll('#header-notifications-unread-count').forEach(txt => {
            txt.textContent = interpolate(uiText.unreadTemplate, { count: unreadCount });
        });

        const html = (!notifications || notifications.length === 0)
            ? `<div class="p-6 text-center text-xs text-dark-muted"><i class="fa-solid fa-bell-slash text-brand-600 block text-lg mb-2 opacity-80"></i>${escapeHtml(uiText.noNotifications)}</div>`
            : notifications.slice(0, 5).map(n => `
                <div class="p-3.5 flex items-start gap-3 transition-colors cursor-pointer header-popover-item ${n.unread ? 'unread-item bg-brand-600/5' : ''}" data-notif-id="${n.id}">
                    <div class="w-9 h-9 rounded-xl bg-brand-500/15 text-brand-400 text-sm flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h5 class="text-xs font-semibold text-white m-0 truncate item-title">${escapeHtml(n.title)}</h5>
                            <span class="text-[10px] text-dark-muted flex-shrink-0">${escapeHtml(n.time || '')}</span>
                        </div>
                        <p class="text-xs text-dark-muted m-0 mt-1 line-clamp-2 item-text">${escapeHtml(n.text)}</p>
                    </div>
                    ${n.unread ? '<span class="w-2 h-2 rounded-full bg-brand-600 flex-shrink-0 mt-1.5"></span>' : ''}
                </div>
            `).join('');

        lists.forEach(notifList => {
            notifList.innerHTML = html;
            notifList.querySelectorAll('[data-notif-id]').forEach(el => {
                el.addEventListener('click', () => {
                    const id = parseInt(el.dataset.notifId, 10);
                    const notif = notifications.find(n => n.id === id);
                    if (notif) {
                        notif.unread = false;
                        renderNotifications();
                    }
                });
            });
        });
    }

    async function loadPrivateMessagesFromDb() {
        try {
            const container = document.querySelector('#header-messages-container[data-conversations-url]') || document.querySelector('#header-messages-dropdown');
            const url = container?.dataset?.conversationsUrl || '';
            if (!url) return;
            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                if (json && Array.isArray(json.data)) {
                    privateMessages = json.data;
                    renderMessages();
                }
            }
        } catch (e) {
            renderMessages();
        }
    }

    async function loadNotificationsFromDb() {
        try {
            const container = document.querySelector('#header-notifications-container[data-notifications-url]') || document.querySelector('#header-notifications-dropdown');
            const url = container?.dataset?.notificationsUrl || '';
            if (!url) return;
            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                if (json && Array.isArray(json.data)) {
                    notifications = json.data;
                    renderNotifications();
                }
            }
        } catch (e) {
            renderNotifications();
        }
    }

    renderMessages();
    renderNotifications();
    loadPrivateMessagesFromDb();
    loadNotificationsFromDb();

    document.addEventListener('click', (e) => {
        // Messages Toggle
        const msgBtn = e.target.closest('#header-messages-toggle');
        if (msgBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = msgBtn.closest('#header-messages-container') || msgBtn.parentElement;
            const dropdown = container?.querySelector('#header-messages-dropdown');
            document.querySelectorAll('#header-notifications-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (dropdown) dropdown.classList.toggle('hidden');
            return;
        }

        // Notifications Toggle
        const notifBtn = e.target.closest('#header-notifications-toggle');
        if (notifBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = notifBtn.closest('#header-notifications-container') || notifBtn.parentElement;
            const dropdown = container?.querySelector('#header-notifications-dropdown');
            document.querySelectorAll('#header-messages-dropdown, #header-user-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
            if (dropdown) dropdown.classList.toggle('hidden');
            return;
        }

        // User Toggle
        const userBtn = e.target.closest('#header-user-toggle');
        if (userBtn) {
            e.preventDefault();
            e.stopPropagation();
            const container = userBtn.closest('#header-user-container') || userBtn.parentElement;
            const dropdown = container?.querySelector('#header-user-dropdown');
            const chevron = container?.querySelector('#header-user-chevron');
            document.querySelectorAll('#header-messages-dropdown, #header-notifications-dropdown, #header-language-dropdown').forEach(d => d.classList.add('hidden'));
            if (dropdown) {
                const isHidden = dropdown.classList.toggle('hidden');
                if (chevron) chevron.classList.toggle('rotate-180', !isHidden);
            }
            return;
        }

        // Mark All Messages Read
        const msgMarkAllBtn = e.target.closest('#header-messages-mark-all');
        if (msgMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            privateMessages.forEach(m => m.unread = false);
            renderMessages();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/api/v1/conversations/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(err => console.error('Mark all messages read error:', err));
            return;
        }

        // Mark All Notifications Read
        const notifMarkAllBtn = e.target.closest('#header-notifications-mark-all');
        if (notifMarkAllBtn) {
            e.preventDefault();
            e.stopPropagation();
            notifications.forEach(n => n.unread = false);
            renderNotifications();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/api/v1/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            }).catch(err => console.error('Mark all notifications read error:', err));
            return;
        }

        // Close dropdowns on click outside
        if (!e.target.closest('#header-messages-container')) {
            document.querySelectorAll('#header-messages-dropdown').forEach(d => d.classList.add('hidden'));
        }
        if (!e.target.closest('#header-notifications-container')) {
            document.querySelectorAll('#header-notifications-dropdown').forEach(d => d.classList.add('hidden'));
        }
        if (!e.target.closest('#header-user-container')) {
            document.querySelectorAll('#header-user-dropdown').forEach(d => d.classList.add('hidden'));
            document.querySelectorAll('#header-user-chevron').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    // === Unified SweetAlert Notification & Modal System (AppNotify) ===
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
                confirmButtonText: lang.swalOk || 'Tamam',
                cancelButtonText: lang.swalCancel || 'Vazgeç',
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

        alert: function(options = {}) {
            const isToast = !!options.toast;
            const swal = this.getSwal(isToast);
            if (!swal) {
                if (options.text) alert(options.text);
                return Promise.resolve({ isConfirmed: true });
            }

            const lang = document.querySelector('[data-swal-config]')?.dataset || {};
            const defaults = isToast ? {
                icon: 'info',
                title: 'Bilgi',
                text: '',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            } : {
                icon: 'info',
                title: 'Bilgi',
                text: '',
                confirmButtonText: options.confirmButtonText || lang.swalOk || 'Tamam',
                showConfirmButton: true
            };

            return swal.fire(Object.assign({}, defaults, options));
        },

        success: function(text, title = 'Başarılı', options = {}) {
            return this.alert(Object.assign({ icon: 'success', title: title, text: text }, options));
        },

        error: function(text, title = 'Hata', options = {}) {
            return this.alert(Object.assign({ icon: 'error', title: title, text: text }, options));
        },

        warning: function(text, title = 'Uyarı', options = {}) {
            return this.alert(Object.assign({ icon: 'warning', title: title, text: text }, options));
        },

        info: function(text, title = 'Bilgi', options = {}) {
            return this.alert(Object.assign({ icon: 'info', title: title, text: text }, options));
        },

        toast: function(text, icon = 'success', title = '') {
            return this.alert({ text, icon, title, toast: true });
        },

        toastSuccess: function(text, title = 'Başarılı') {
            return this.toast(text, 'success', title);
        },

        toastError: function(text, title = 'Hata') {
            return this.toast(text, 'error', title);
        },

        toastWarning: function(text, title = 'Uyarı') {
            return this.toast(text, 'warning', title);
        },

        toastInfo: function(text, title = 'Bilgi') {
            return this.toast(text, 'info', title);
        },

        confirm: function(options = {}) {
            const swal = this.getSwal(false);
            if (!swal) return Promise.resolve({ isConfirmed: window.confirm(options.text || 'Emin misiniz?') });

            const lang = document.querySelector('[data-swal-config]')?.dataset || {};
            const defaults = {
                icon: 'warning',
                title: options.title || lang.swalWarning || 'Emin misiniz?',
                text: options.text || '',
                showCancelButton: true,
                confirmButtonText: options.confirmButtonText || lang.swalConfirmYes || 'Evet, Devam Et',
                cancelButtonText: options.cancelButtonText || lang.swalConfirmNo || 'Vazgeç'
            };

            return swal.fire(Object.assign({}, defaults, options));
        }
    };

    window.getSwalDark = function(isToast = false) {
        return window.AppNotify.getSwal(isToast);
    };

    window.SwalDark = window.AppNotify.getSwal();

    window.showToast = function(text, icon = 'success', title = '') {
        return window.AppNotify.toast(text, icon, title);
    };

    window.showAlert = function(text, icon = 'info', title = '') {
        return window.AppNotify.alert({ text, icon, title, confirmButtonText: 'Tamam' });
    };

    window.showConfirm = function(text, title = '', confirmBtn = '', cancelBtn = '', icon = 'warning') {
        return window.AppNotify.confirm({ text, title, confirmButtonText: confirmBtn, cancelButtonText: cancelBtn, icon });
    };

    document.querySelectorAll('[data-swal-type]').forEach(el => {
        const type = el.getAttribute('data-swal-type') || 'info';
        const title = el.getAttribute('data-swal-title') || '';
        const text = el.getAttribute('data-swal-text') || el.innerText || '';
        const isToast = el.hasAttribute('data-swal-toast');

        if (isToast) {
            window.showToast(text, type, title);
        } else {
            const swal = window.getSwalDark();
            if (!swal) return;
            swal.fire({
                icon: type,
                title: title,
                text: text
            });
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        const confirmMsg = form.getAttribute('data-confirm') || form.getAttribute('data-swal-confirm');
        const swal = window.getSwalDark();
        if (confirmMsg && swal && !form.dataset.swalBypassed) {
            e.preventDefault();
            const confirmTitle = form.getAttribute('data-swal-title') || lang.swalWarning || '';
            const confirmButtonText = form.getAttribute('data-swal-confirm-btn') || lang.swalConfirmYes || '';
            const cancelButtonText = form.getAttribute('data-swal-cancel-btn') || lang.swalConfirmNo || '';
            const iconType = form.getAttribute('data-swal-type') || 'warning';

            swal.fire({
                title: confirmTitle,
                text: confirmMsg,
                icon: iconType,
                showCancelButton: true,
                confirmButtonText: confirmButtonText,
                cancelButtonText: cancelButtonText
            }).then((result) => {
                if (result.isConfirmed) {
                    const endpoint = form.dataset.endpoint || '';
                    const method = form.dataset.method || '';
                    const csrf = form.dataset.csrf || '';
                    if (!endpoint || !method || !csrf) return;
                    form.action = endpoint;
                    form.method = method === 'GET' || method === 'POST' ? method : 'POST';
                    let methodInput = form.querySelector('input[name="_method"]');
                    if (method !== 'GET' && method !== 'POST') {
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
        }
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

    const initSocialDropdown = () => {
        const dropdownBtn = document.getElementById('platform-dropdown-btn');
        const dropdownMenu = document.getElementById('platform-dropdown-menu');
        const dropdownArrow = document.getElementById('dropdown-arrow');
        const selectedInput = document.getElementById('selected-platform');
        const selectedDisplay = document.getElementById('platform-selected-display');
        const searchInput = document.getElementById('platform-search-input');
        const items = document.querySelectorAll('.platform-option-item');
        const urlInput = document.getElementById('social-url-input');

        const previewIconWrapper = document.getElementById('preview-icon-wrapper');
        const previewIcon = document.getElementById('preview-icon');
        const previewLabel = document.getElementById('preview-label');
        const previewUrl = document.getElementById('preview-url');

        if (!dropdownBtn || !dropdownMenu) return;

        const toggleDropdown = (show) => {
            const isHidden = dropdownMenu.classList.contains('hidden');
            const shouldShow = show !== undefined ? show : isHidden;
            if (shouldShow) {
                dropdownMenu.classList.remove('hidden');
                if (dropdownArrow) dropdownArrow.classList.add('rotate-180');
                if (searchInput) searchInput.focus();
            } else {
                dropdownMenu.classList.add('hidden');
                if (dropdownArrow) dropdownArrow.classList.remove('rotate-180');
            }
        };

        dropdownBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            toggleDropdown();
        });

        document.addEventListener('click', (e) => {
            if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                toggleDropdown(false);
            }
        });

        items.forEach((item) => {
            const color = item.getAttribute('data-color') || '#24292e';
            const textColor = item.getAttribute('data-text-color') || ((color === '#FFFC00' || color === '#53FC18') ? '#000000' : '#ffffff');
            const iconBadge = item.querySelector('.platform-icon-badge');
            if (iconBadge) {
                iconBadge.style.backgroundColor = color;
                iconBadge.style.color = textColor;
            }

            item.addEventListener('click', () => {
                const val = item.getAttribute('data-value') || '';
                const label = item.getAttribute('data-label') || '';
                const icon = item.getAttribute('data-icon') || '';
                const itemColor = item.getAttribute('data-color') || '#24292e';
                const itemTextColor = item.getAttribute('data-text-color') || ((itemColor === '#FFFC00' || itemColor === '#53FC18') ? '#000000' : '#ffffff');

                if (selectedInput) selectedInput.value = val;
                if (selectedDisplay) {
                    selectedDisplay.innerHTML = `<span class="w-8 h-8 rounded-lg flex items-center justify-center text-sm shadow-sm flex-shrink-0" style="background-color: ${itemColor}; color: ${itemTextColor};"><i class="${icon}"></i></span><span class="font-bold text-sm text-white">${label}</span>`;
                }

                if (previewIconWrapper) {
                    previewIconWrapper.style.backgroundColor = itemColor;
                    previewIconWrapper.style.color = itemTextColor;
                }
                if (previewIcon) previewIcon.className = icon;
                if (previewLabel) previewLabel.textContent = label;

                toggleDropdown(false);
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase().trim();
                items.forEach((item) => {
                    const label = (item.getAttribute('data-label') || '').toLowerCase();
                    const val = (item.getAttribute('data-value') || '').toLowerCase();
                    if (label.includes(query) || val.includes(query)) {
                        item.classList.remove('hidden');
                    } else {
                        item.classList.add('hidden');
                    }
                });
            });
        }

        if (urlInput && previewUrl) {
            urlInput.addEventListener('input', () => {
                previewUrl.textContent = urlInput.value.trim() || 'https://...';
            });
        }
    };

    initSocialDropdown();

    function exportTableData(container, format) {
        const table = container.querySelector('table');
        if (!table) return;

        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            if (th.querySelector('[data-bulk-master]') || th.innerText.trim() === 'İŞLEMLER' || th.innerText.trim() === 'ACTIONS') return;
            headers.push(th.innerText.trim());
        });

        const rows = [];
        table.querySelectorAll('tbody tr:not(.hidden)').forEach(tr => {
            if (tr.style.display === 'none') return;
            const rowData = [];
            const tds = tr.querySelectorAll('td');
            tds.forEach((td, idx) => {
                const th = table.querySelectorAll('thead th')[idx];
                if (th && (th.querySelector('[data-bulk-master]') || th.innerText.trim() === 'İŞLEMLER' || th.innerText.trim() === 'ACTIONS')) return;
                rowData.push(td.innerText.trim().replace(/\s+/g, ' '));
            });
            if (rowData.length > 0) rows.push(rowData);
        });

        const filename = 'table-export-' + new Date().toISOString().slice(0, 10);

        if (format === 'csv' || format === 'excel') {
            let csvContent = '\uFEFF' + headers.map(h => `"${h.replace(/"/g, '""')}"`).join(';') + '\n';
            rows.forEach(r => {
                csvContent += r.map(v => `"${v.replace(/"/g, '""')}"`).join(';') + '\n';
            });
            downloadBlob(csvContent, filename + '.csv', 'text/csv;charset=utf-8;');
        } else if (format === 'docx') {
            let htmlDoc = `<html xmlns:o='urn:schemas-microsoft-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
            <head><meta charset='utf-8'><title>Export</title>
            <style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 12px; }
                th { background-color: #2563eb; color: #ffffff; padding: 10px; text-align: left; border: 1px solid #ddd; }
                td { padding: 8px; border: 1px solid #ddd; }
                tr:nth-child(even) { background-color: #f9fafb; }
            </style>
            </head><body>
            <h2>Rapor Tablosu - ${new Date().toLocaleDateString('tr-TR')}</h2>
            <table>
                <thead><tr>${headers.map(h => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>
                <tbody>${rows.map(r => `<tr>${r.map(v => `<td>${escapeHtml(v)}</td>`).join('')}</tr>`).join('')}</tbody>
            </table>
            </body></html>`;
            downloadBlob(htmlDoc, filename + '.docx', 'application/vnd.ms-word;');
        } else if (format === 'txt') {
            let txtContent = headers.join('\t') + '\n';
            txtContent += '-'.repeat(80) + '\n';
            rows.forEach(r => {
                txtContent += r.join('\t') + '\n';
            });
            downloadBlob(txtContent, filename + '.txt', 'text/plain;charset=utf-8;');
        } else if (format === 'pdf') {
            const printWin = window.open('', '_blank');
            if (!printWin) return;
            printWin.document.write(`
                <html><head><title>Tablo Raporu (PDF)</title>
                <style>
                    body { font-family: sans-serif; margin: 20px; color: #333; }
                    h2 { color: #2563eb; border-bottom: 2px solid #2563eb; padding-bottom: 5px; }
                    table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 12px; }
                    th { background: #1e293b; color: #fff; text-align: left; padding: 8px; font-size: 11px; }
                    td { border-bottom: 1px solid #e2e8f0; padding: 8px; }
                    tr:nth-child(even) { background: #f8fafc; }
                    @media print { body { margin: 0; } }
                </style></head><body>
                <h2>Tablo Verileri Raporu</h2>
                <p style="font-size: 11px; color: #64748b;">Oluşturulma Tarihi: ${new Date().toLocaleString('tr-TR')}</p>
                <table>
                    <thead><tr>${headers.map(h => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>
                    <tbody>${rows.map(r => `<tr>${r.map(v => `<td>${escapeHtml(v)}</td>`).join('')}</tr>`).join('')}</tbody>
                </table>
                <script>window.onload = () => { window.print(); window.close(); }</script>
                </body></html>
            `);
            printWin.document.close();
        }
    }

    function downloadBlob(content, filename, contentType) {
        const blob = new Blob([content], { type: contentType });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(() => {
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }, 100);
    }

    // === Sortable Pointer-Based Drag Module (Cards + Table) ===
    function initSortableContainers() {
        const containers = document.querySelectorAll('[data-sortable-container]');
        containers.forEach(container => {
            const reorderUrl = container.dataset.reorderUrl;

            let dragState = null;
            let rAF = null;

            function getItemId(item) {
                if (!item) return '';
                if (item.dataset.catId) return item.dataset.catId;
                if (item.dataset.sortId) return item.dataset.sortId;
                const el = item.querySelector('[data-sort-id]');
                if (el) return el.getAttribute('data-sort-id') || el.dataset.sortId || '';
                const inp = item.querySelector('input[name="id"]');
                if (inp && inp.value) return inp.value;
                return '';
            }

            function getTableBody() {
                return container.querySelector('[data-table-body="table"]') || container.querySelector('tbody');
            }

            function getCardsBody() {
                return container.querySelector('[data-table-body="cards"]') || container.querySelector('[data-table-view="cards"]');
            }

            function getItems(bodyEl, isCardsMode) {
                if (!bodyEl) return [];
                const selector = isCardsMode ? 'div[data-table-card]' : 'tr[data-table-row]';
                return Array.from(bodyEl.querySelectorAll(selector)).filter(r => getItemId(r) !== '');
            }

            function updateBadges() {
                const tableBody = getTableBody();
                if (tableBody) {
                    getItems(tableBody, false).forEach((item, idx) => {
                        const badge = item.querySelector('.data-order-badge');
                        if (badge) badge.textContent = '#' + (idx + 1);
                    });
                }
                const cardsBody = getCardsBody();
                if (cardsBody) {
                    getItems(cardsBody, true).forEach((item, idx) => {
                        const badge = item.querySelector('.data-order-badge');
                        if (badge) badge.textContent = '#' + (idx + 1);
                    });
                }
            }

            function syncOtherViewOrder(primaryBody, isCardsMode) {
                const primaryItems = getItems(primaryBody, isCardsMode);
                const targetBody = isCardsMode ? getTableBody() : getCardsBody();
                if (!targetBody) return;

                const targetItems = getItems(targetBody, !isCardsMode);
                const targetMap = new Map();
                targetItems.forEach(item => {
                    const id = getItemId(item);
                    if (id) targetMap.set(id, item);
                });

                primaryItems.forEach(pItem => {
                    const id = getItemId(pItem);
                    const tItem = targetMap.get(id);
                    if (tItem) {
                        targetBody.appendChild(tItem);
                    }
                });
            }

            function getFamilyGroup(parentItem, bodyEl, isCardsMode) {
                const parentDepth = parseInt(parentItem.dataset.depth || '0', 10);
                const allItems = getItems(bodyEl, isCardsMode);
                const parentIndex = allItems.indexOf(parentItem);
                if (parentIndex === -1) return [parentItem];

                const family = [parentItem];
                for (let i = parentIndex + 1; i < allItems.length; i++) {
                    const r = allItems[i];
                    const rDepth = parseInt(r.dataset.depth || '0', 10);
                    if (rDepth > parentDepth) {
                        family.push(r);
                    } else {
                        break;
                    }
                }
                return family;
            }

            function onPointerDown(e) {
                const handle = e.target.closest('[data-drag-handle]');
                if (!handle) return;

                const item = handle.closest('tr[data-table-row], div[data-table-card]');
                if (!item || !getItemId(item)) return;

                if (e.target.closest('button:not([data-drag-handle]), input, select, a, form')) return;

                e.preventDefault();
                e.stopPropagation();

                const isCardsMode = item.tagName !== 'TR';
                const bodyEl = item.parentElement;
                const familyGroup = getFamilyGroup(item, bodyEl, isCardsMode);
                const rect = item.getBoundingClientRect();

                // Add sorting active class to body container to disable transition glitches
                bodyEl.classList.add('is-sorting-active');

                // Create placeholder matching exact size & style
                let placeholder;
                if (isCardsMode) {
                    placeholder = document.createElement('div');
                    placeholder.className = 'sortable-placeholder rounded-2xl border-2 border-dashed border-brand-600/80 bg-brand-600/10 shadow-inner flex items-center justify-center p-6 text-xs text-brand-400 font-bold';
                    placeholder.style.height = rect.height + 'px';
                    placeholder.style.minHeight = rect.height + 'px';
                    placeholder.style.transition = 'none';
                    placeholder.innerHTML = '<span class="flex items-center gap-2"><i class="fa-solid fa-arrows-up-down-left-right animate-pulse"></i>Buraya Bırakın</span>';
                } else {
                    const colCount = item.children.length;
                    placeholder = document.createElement('tr');
                    placeholder.className = 'sortable-placeholder';
                    placeholder.innerHTML = '<td colspan="' + colCount + '" style="height:' + (rect.height * familyGroup.length) + 'px; background: rgba(235,21,54,0.1); border: 2px dashed #eb1536; text-align:center; vertical-align:middle;" class="text-brand-400 font-bold text-xs"><i class="fa-solid fa-arrows-up-down-left-right mr-2"></i>Buraya Bırakın</td>';
                }

                // Float the dragged item using GPU transform
                item.classList.add('is-dragging');
                item.style.position = 'fixed';
                item.style.zIndex = '99999';
                item.style.left = rect.left + 'px';
                item.style.top = rect.top + 'px';
                item.style.width = rect.width + 'px';
                item.style.height = rect.height + 'px';
                item.style.pointerEvents = 'none';
                item.style.boxShadow = '0 20px 50px rgba(0,0,0,0.8), 0 0 25px rgba(235,21,54,0.4)';
                item.style.outline = '2px dashed #eb1536';
                item.style.outlineOffset = '-2px';
                item.style.background = '#0d0e12';
                item.style.borderRadius = isCardsMode ? '1rem' : '0.75rem';
                item.style.opacity = '0.95';
                item.style.transform = 'translate3d(0, 0, 0)';
                item.style.willChange = 'transform';
                item.style.transition = 'none';

                if (!isCardsMode) {
                    familyGroup.slice(1).forEach(child => {
                        child.style.display = 'none';
                    });
                }

                bodyEl.insertBefore(placeholder, item);

                const startX = e.touches ? e.touches[0].clientX : e.clientX;
                const startY = e.touches ? e.touches[0].clientY : e.clientY;

                dragState = {
                    item: item,
                    bodyEl: bodyEl,
                    isCardsMode: isCardsMode,
                    familyGroup: familyGroup,
                    placeholder: placeholder,
                    currentTarget: null,
                    startX: startX,
                    startY: startY,
                    currentX: startX,
                    currentY: startY,
                    rect: rect
                };

                document.addEventListener('mousemove', onPointerMove, { passive: false });
                document.addEventListener('touchmove', onPointerMove, { passive: false });
                document.addEventListener('mouseup', onPointerUp);
                document.addEventListener('touchend', onPointerUp);
            }

            function onPointerMove(e) {
                if (!dragState) return;
                e.preventDefault();

                dragState.currentX = e.touches ? e.touches[0].clientX : e.clientX;
                dragState.currentY = e.touches ? e.touches[0].clientY : e.clientY;

                if (!rAF) {
                    rAF = requestAnimationFrame(updateDragPosition);
                }
            }

            function updateDragPosition() {
                rAF = null;
                if (!dragState) return;

                const { item, bodyEl, isCardsMode, placeholder, startX, startY, currentX, currentY } = dragState;

                const deltaX = currentX - startX;
                const deltaY = currentY - startY;

                // Hardware GPU accelerated 60FPS transform update
                item.style.transform = `translate3d(${deltaX}px, ${deltaY}px, 0)`;

                // Dynamic Target Lookup (Live, Shift-Aware & Gap-Resistant)
                let insertBefore = null;

                // 1. Try element directly under pointer
                const elUnderCursor = document.elementFromPoint(currentX, currentY);
                const selector = isCardsMode ? 'div[data-table-card]' : 'tr[data-table-row]';
                const targetCard = elUnderCursor ? elUnderCursor.closest(selector) : null;

                if (targetCard && targetCard.parentElement === bodyEl && targetCard !== item && targetCard !== placeholder) {
                    const tRect = targetCard.getBoundingClientRect();
                    const midY = tRect.top + tRect.height / 2;
                    const midX = tRect.left + tRect.width / 2;

                    let isAfter;
                    if (isCardsMode) {
                        const inSameRow = currentY >= tRect.top && currentY <= tRect.bottom;
                        isAfter = inSameRow ? (currentX > midX) : (currentY > midY);
                    } else {
                        isAfter = currentY > midY;
                    }

                    insertBefore = isAfter ? targetCard.nextSibling : targetCard;
                    if (insertBefore === placeholder) {
                        insertBefore = dragState.currentTarget;
                    }
                } else {
                    // 2. Fallback: pointer is in grid gaps/padding. Find nearest card by live distance.
                    const parentId = item.dataset.parentId || '0';
                    const isSubcategory = parentId !== '0' && parentId !== '';

                    let validSiblings = Array.from(bodyEl.children).filter(
                        r => r !== item && r !== placeholder && (isCardsMode ? r.matches('div[data-table-card]') : r.tagName === 'TR')
                    );

                    if (isSubcategory) {
                        const sameParent = validSiblings.filter(r => (r.dataset.parentId || '0') === parentId);
                        if (sameParent.length > 0) validSiblings = sameParent;
                    } else {
                        const rootOnly = validSiblings.filter(r => (r.dataset.parentId || '0') === '0');
                        if (rootOnly.length > 0) validSiblings = rootOnly;
                    }

                    if (validSiblings.length > 0) {
                        let closestSibling = null;
                        let minDistance = Infinity;

                        for (const sib of validSiblings) {
                            const sRect = sib.getBoundingClientRect();
                            const midX = sRect.left + sRect.width / 2;
                            const midY = sRect.top + sRect.height / 2;
                            const dist = Math.hypot(currentX - midX, currentY - midY);

                            if (dist < minDistance) {
                                minDistance = dist;
                                closestSibling = { element: sib, rect: sRect, midX, midY };
                            }
                        }

                        if (closestSibling) {
                            let isAfter;
                            if (isCardsMode) {
                                const inSameRow = currentY >= closestSibling.rect.top && currentY <= closestSibling.rect.bottom;
                                isAfter = inSameRow ? (currentX > closestSibling.midX) : (currentY > closestSibling.midY);
                            } else {
                                isAfter = currentY > closestSibling.midY;
                            }
                            insertBefore = isAfter ? closestSibling.element.nextSibling : closestSibling.element;
                            if (insertBefore === placeholder) {
                                insertBefore = dragState.currentTarget;
                            }
                        }
                    }
                }

                // ONLY MUTATE DOM WHEN TARGET ACTUALLY CHANGES
                if (insertBefore !== dragState.currentTarget) {
                    dragState.currentTarget = insertBefore;
                    if (insertBefore) {
                        bodyEl.insertBefore(placeholder, insertBefore);
                    } else {
                        bodyEl.appendChild(placeholder);
                    }
                }
            }

            function onPointerUp() {
                if (!dragState) return;

                if (rAF) {
                    cancelAnimationFrame(rAF);
                    rAF = null;
                }

                document.removeEventListener('mousemove', onPointerMove);
                document.removeEventListener('touchmove', onPointerMove);
                document.removeEventListener('mouseup', onPointerUp);
                document.removeEventListener('touchend', onPointerUp);

                const { item, bodyEl, isCardsMode, familyGroup, placeholder } = dragState;

                bodyEl.classList.remove('is-sorting-active');

                // Reset styles
                familyGroup.forEach(r => {
                    r.classList.remove('is-dragging');
                    r.style.cssText = '';
                    r.style.display = '';
                });

                familyGroup.forEach(r => {
                    bodyEl.insertBefore(r, placeholder);
                });
                placeholder.remove();
                dragState = null;

                // Sync the other view mode layout & badges
                syncOtherViewOrder(bodyEl, isCardsMode);
                updateBadges();
                saveOrder(bodyEl, isCardsMode);
            }

            function saveOrder(bodyEl, isCardsMode) {
                const orderIds = getItems(bodyEl, isCardsMode).map(getItemId).filter(Boolean);
                if (!reorderUrl || orderIds.length === 0) return;

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                fetch(reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ order: orderIds })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.AppNotify.success(data.message || 'Sıralama başarıyla kaydedildi.', 'Sıralama Güncellendi');
                    } else {
                        window.AppNotify.error(data.error || 'Sıralama kaydedilemedi.', 'Hata');
                    }
                })
                .catch(err => {
                    console.error('Reorder error:', err);
                    window.AppNotify.error('Sıralama güncellenirken bir ağ hatası oluştu.', 'Bağlantı Hatası');
                });
            }

            container.addEventListener('mousedown', onPointerDown);
            container.addEventListener('touchstart', onPointerDown, { passive: false });
        });
    }

    initSortableContainers();

    /* ─── FormBuilder – Premium File Upload Zone JS ─── */
    (function initUploadZones() {
        document.querySelectorAll('.fb-upload-zone').forEach(zone => {
            const input = zone.querySelector('.fb-upload-input');
            const idle  = zone.querySelector('.fb-upload-idle');
            const filled = zone.querySelector('.fb-upload-filled');
            if (!input || !idle || !filled) return;

            const thumb     = filled.querySelector('.fb-upload-thumb');
            const fileIcon  = filled.querySelector('.fb-upload-file-icon');
            const fname     = filled.querySelector('.fb-upload-fname');
            const fsize     = filled.querySelector('.fb-upload-fsize');
            const removeBtn = filled.querySelector('.fb-upload-remove');

            function formatSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / 1048576).toFixed(2) + ' MB';
            }

            function showFilled(file) {
                idle.style.display = 'none';
                filled.style.display = 'flex';
                fname.textContent = file.name;
                fsize.textContent = formatSize(file.size);

                const isImage = file.type.startsWith('image/');
                if (isImage && thumb) {
                    const reader = new FileReader();
                    reader.onload = e => {
                        thumb.src = e.target.result;
                        thumb.style.display = 'block';
                        if (fileIcon) fileIcon.style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                } else {
                    if (thumb) thumb.style.display = 'none';
                    if (fileIcon) fileIcon.style.display = 'flex';
                }

                // hide native input from pointer (still submits)
                input.style.pointerEvents = 'none';
                zone.style.cursor = 'default';
                zone.style.borderStyle = 'solid';
                zone.style.borderColor = 'var(--brand-border)';
            }

            function reset() {
                input.value = '';
                idle.style.display = 'flex';
                filled.style.display = 'none';
                if (thumb) { thumb.src = ''; thumb.style.display = 'block'; }
                if (fileIcon) fileIcon.style.display = 'none';
                input.style.pointerEvents = '';
                zone.style.cursor = '';
                zone.style.borderStyle = '';
                zone.style.borderColor = '';
            }

            input.addEventListener('change', () => {
                if (input.files && input.files[0]) {
                    showFilled(input.files[0]);
                }
            });

            if (removeBtn) {
                removeBtn.addEventListener('click', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    reset();
                });
            }

            // drag-and-drop visuals
            let dragCounter = 0;
            zone.addEventListener('dragenter', e => {
                e.preventDefault();
                dragCounter++;
                zone.classList.add('is-dragover');
            });
            zone.addEventListener('dragleave', e => {
                e.preventDefault();
                dragCounter--;
                if (dragCounter <= 0) {
                    dragCounter = 0;
                    zone.classList.remove('is-dragover');
                }
            });
            zone.addEventListener('dragover', e => e.preventDefault());
            zone.addEventListener('drop', e => {
                e.preventDefault();
                dragCounter = 0;
                zone.classList.remove('is-dragover');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    input.files = e.dataTransfer.files;
                    showFilled(e.dataTransfer.files[0]);
                }
            });
        });
    })();

    // Inline Parent Category Assignment Handler from Table (Custom & Native Select Support)
    document.addEventListener('change', function(e) {
        let select = e.target.closest('[data-inline-parent-select]');
        let parentId = null;
        let catId = null;

        if (select) {
            catId = select.dataset.catId;
            parentId = select.value;
        } else {
            const customContainer = e.target.closest('[data-custom-select]');
            if (customContainer) {
                const nativeSel = customContainer.parentElement?.querySelector('select[data-inline-parent-select]') || customContainer.nextElementSibling;
                if (nativeSel && nativeSel.matches('[data-inline-parent-select]')) {
                    select = nativeSel;
                    catId = select.dataset.catId;
                    const valArray = JSON.parse(customContainer.dataset.selectValue || '[]');
                    parentId = valArray[0] || '0';
                }
            }
        }

        if (!select || !catId || parentId === null) return;

        const tableContainer = select.closest('[data-sortable-container]');
        const reorderUrl = (tableContainer && tableContainer.dataset.reorderUrl) || '/admin/categories/reorder-ajax';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (select.dataset.updating === 'true') return;
        select.dataset.updating = 'true';

        fetch(reorderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                category_id: catId,
                parent_id: parentId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Üst kategori güncellendi.', 'success');
                }
                setTimeout(() => window.location.reload(), 300);
            } else {
                window.AppNotify.error(data.error || 'Üst kategori güncellenemedi.');
                delete select.dataset.updating;
            }
        })
        .catch(err => {
            console.error(err);
            delete select.dataset.updating;
        });
    });
});


