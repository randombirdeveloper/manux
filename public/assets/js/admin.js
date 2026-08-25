document.addEventListener('DOMContentLoaded', () => {
    // === Sidebar Toggle ===
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarToggleHeader = document.getElementById('sidebar-toggle-header');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    
    const toggleSidebar = (e) => {
        if (e) e.stopPropagation();
        if (!sidebar) return;
        
        // On mobile (window.innerWidth < 768)
        if (window.innerWidth < 768) {
            sidebar.classList.toggle('-translate-x-full');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('hidden');
        } else {
            // On desktop
            sidebar.classList.toggle('w-64');
            sidebar.classList.toggle('w-20');
            document.querySelectorAll('.brand-text, .user-profile-info, nav span').forEach(el => {
                el.classList.toggle('hidden');
            });
        }
    };

    if (sidebarToggle) sidebarToggle.addEventListener('click', toggleSidebar);
    if (sidebarToggleHeader) sidebarToggleHeader.addEventListener('click', toggleSidebar);
    
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => {
            if (sidebar) sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });
    }

    // === Sidebar Dropdown Menu Toggle (Robust Event Delegation) ===
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-sidebar-dropdown]');
        if (!btn) return;
        
        e.preventDefault();
        e.stopPropagation();
        
        const targetId = btn.dataset.sidebarDropdown || btn.getAttribute('data-sidebar-dropdown');
        if (!targetId) return;
        
        const submenu = document.getElementById(targetId);
        const chevron = btn.querySelector('[data-sidebar-chevron]');
        
        if (submenu) {
            submenu.classList.toggle('hidden');
        }
        if (chevron) {
            chevron.classList.toggle('rotate-180');
        }
    });

    // === Table Sorting (Header Clicks) ===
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

            // Reset all sort indicators in this table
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

    // === Table Toolbar Widget 1: Live Filter Search Widget ===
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

    // === Table Toolbar Widget 2: Column Sort Dropdown Widget ===
    document.addEventListener('change', (e) => {
        const select = e.target.closest('.data-table-sort-select');
        if (!select) return;
        const container = select.closest('.data-table-container');
        if (!container) return;

        const val = select.value;
        if (!val) return;
        const parts = val.split('_');
        const dir = parts.pop();
        const key = parts.join('_');

        const table = container.querySelector('table');
        if (!table) return;
        const th = table.querySelector(`[data-sort-key="${key}"]`);
        if (th) {
            th.dataset.sortDir = dir === 'asc' ? 'desc' : 'asc';
            th.click();
        }
    });

    // === Table Toolbar Widget 3: Layout View Mode Switcher (Table vs Card Grid) ===
    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-table-view-toggle]');
        if (!toggleBtn) return;
        const container = toggleBtn.closest('.data-table-container');
        if (!container) return;

        const mode = toggleBtn.dataset.tableViewToggle;
        const tableView = container.querySelector('[data-table-view="table"]');
        const cardsView = container.querySelector('[data-table-view="cards"]');

        if (mode === 'table') {
            if (tableView) tableView.classList.remove('hidden');
            if (cardsView) cardsView.classList.add('hidden');
        } else {
            if (tableView) tableView.classList.add('hidden');
            if (cardsView) cardsView.classList.remove('hidden');
        }

        container.querySelectorAll('[data-table-view-toggle]').forEach(btn => {
            if (btn.dataset.tableViewToggle === mode) {
                btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5';
            } else {
                btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5';
            }
        });
    });

    // === Accordion Toggle ===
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

    // === Permission Group Toggle ===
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

    // === Select All / Deselect All Permissions ===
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

    // === Permission Search ===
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

    // === Custom Checkbox Wrapper Styling ===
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
});
