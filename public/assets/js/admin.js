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
        // Don't handle if inside a custom-select
        if (toggleBtn.closest('[data-custom-select]')) return;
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

    // ===========================================================
    //  CUSTOM SELECT COMPONENT — Full Interactive Logic
    //  Features: open/close, search filtering, single/multi select,
    //  tag removal, clear all, keyboard nav, click-outside-close.
    //  All data comes from dataset attributes — zero inline JS.
    // ===========================================================

    /** Close all open custom selects except the one given */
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

    /** Rebuild hidden inputs and display for a custom select container */
    function syncCustomSelect(container) {
        const isMultiple = container.dataset.selectMultiple === 'true';
        const selectName = container.dataset.selectName;
        const inputName = isMultiple ? selectName + '[]' : selectName;
        const selectedValues = JSON.parse(container.dataset.selectValue || '[]');

        // Rebuild hidden inputs
        container.querySelectorAll('[data-select-hidden-input]').forEach(el => el.remove());
        if (isMultiple) {
            selectedValues.forEach(v => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = inputName;
                inp.value = v;
                inp.dataset.selectHiddenInput = '';
                container.insertBefore(inp, container.firstChild);
            });
        } else {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = inputName;
            inp.value = selectedValues[0] || '';
            inp.dataset.selectHiddenInput = '';
            container.insertBefore(inp, container.firstChild);
        }

        // Update option active states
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

        // Update trigger display
        const display = container.querySelector('[data-select-display]');
        const trigger = container.querySelector('[data-select-trigger]');
        if (!display) return;

        if (isMultiple) {
            if (selectedValues.length === 0) {
                display.innerHTML = 'Select...';
                display.className = 'flex-1 truncate';
                trigger.classList.add('text-dark-muted');
                trigger.classList.remove('text-white');
            } else {
                display.className = 'flex flex-wrap gap-1.5 flex-1 min-w-0';
                let tagsHtml = '';
                selectedValues.forEach(v => {
                    const opt = container.querySelector(`[data-option-value="${v}"]`);
                    const label = opt ? opt.dataset.optionLabel : v;
                    tagsHtml += `<span class='custom-select-tag inline-flex items-center gap-1 bg-brand-600/15 border border-brand-600/40 text-brand-400 text-[11px] font-semibold px-2 py-0.5 rounded-lg'>${label}<span class='custom-select-tag-remove cursor-pointer hover:text-white' data-tag-remove='${v}'>&times;</span></span>`;
                });
                display.innerHTML = tagsHtml;
                trigger.classList.remove('text-dark-muted');
                trigger.classList.add('text-white');
            }
        } else {
            if (selectedValues.length === 0) {
                display.textContent = 'Select...';
                trigger.classList.add('text-dark-muted');
                trigger.classList.remove('text-white');
            } else {
                const opt = container.querySelector(`[data-option-value="${selectedValues[0]}"]`);
                display.textContent = opt ? opt.dataset.optionLabel : selectedValues[0];
                trigger.classList.remove('text-dark-muted');
                trigger.classList.add('text-white');
            }
        }

        // Update count footer in multiple mode
        const countEl = container.querySelector('[data-select-count]');
        if (countEl) {
            countEl.textContent = selectedValues.length + ' selected';
        }
    }

    // --- Trigger Toggle ---
    document.addEventListener('click', (e) => {
        // Tag remove button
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

        // Trigger button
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
                // Focus search input if present
                const searchInput = dropdown.querySelector('[data-select-search]');
                if (searchInput) {
                    setTimeout(() => searchInput.focus(), 50);
                }
            }
            return;
        }

        // Option click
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
                // Close dropdown for single select
                const dropdown = container.querySelector('[data-select-dropdown]');
                if (dropdown) dropdown.classList.add('hidden');
                container.classList.remove('custom-select-open');
            }

            container.dataset.selectValue = JSON.stringify(selected);
            syncCustomSelect(container);
            return;
        }

        // Clear all button
        const clearBtn = e.target.closest('[data-select-clear]');
        if (clearBtn) {
            e.stopPropagation();
            const container = clearBtn.closest('[data-custom-select]');
            if (!container) return;
            container.dataset.selectValue = '[]';
            syncCustomSelect(container);
            return;
        }

        // Click outside — close all open selects (unless inside the dropdown itself)
        if (!e.target.closest('[data-custom-select]')) {
            closeAllCustomSelects(null);
        }
    });

    // --- Search Filter within Custom Select ---
    document.addEventListener('input', (e) => {
        const searchInput = e.target.closest('[data-select-search]');
        if (!searchInput) return;
        const container = searchInput.closest('[data-custom-select]');
        if (!container) return;

        const q = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;
        container.querySelectorAll('[data-select-option]').forEach(opt => {
            const label = (opt.dataset.optionLabel || '').toLowerCase();
            if (q === '' || label.includes(q)) {
                opt.classList.remove('custom-select-option-hidden');
                visibleCount++;
            } else {
                opt.classList.add('custom-select-option-hidden');
            }
        });

        // Show/hide no-results message
        let noResults = container.querySelector('.custom-select-no-results');
        if (visibleCount === 0) {
            if (!noResults) {
                noResults = document.createElement('div');
                noResults.className = 'custom-select-no-results';
                noResults.textContent = 'No options found';
                const list = container.querySelector('[data-select-options-list]');
                if (list) list.appendChild(noResults);
            }
            noResults.classList.remove('hidden');
        } else if (noResults) {
            noResults.classList.add('hidden');
        }
    });

    // --- Keyboard: Escape closes, navigate with arrow keys ---
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllCustomSelects(null);
        }
    });
});
