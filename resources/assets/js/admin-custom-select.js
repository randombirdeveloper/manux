document.addEventListener('DOMContentLoaded', () => {
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const interpolate = (template, values) => window.AdminUtils?.interpolate(template, values) || Object.entries(values || {}).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );

    function setCustomSelectOpenState(container, isOpen) {
        if (!container) return;
        const dropdown = container.querySelector('[data-select-dropdown]');
        const trigger = container.querySelector('[data-select-trigger]');
        const parentGroup = container.closest('.space-y-1\\.5, .form-group, [class*="space-y"]') || container.parentElement;

        if (isOpen) {
            if (dropdown) {
                dropdown.classList.remove('hidden');
            }
            container.classList.add('custom-select-open');
            if (parentGroup && parentGroup !== document.body && !parentGroup.matches('form, main, body, html')) {
                parentGroup.classList.add('custom-select-parent-open');
            }
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
        } else {
            if (dropdown) {
                dropdown.classList.add('hidden');
            }
            container.classList.remove('custom-select-open');
            if (parentGroup) {
                parentGroup.classList.remove('custom-select-parent-open');
            }
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    }

    function closeAllCustomSelects(except) {
        document.querySelectorAll('[data-custom-select]').forEach(container => {
            if (container === except) return;
            setCustomSelectOpenState(container, false);
        });
    }

    function getCustomSelectIconName(value) {
        const tokens = String(value || '').match(/\bfa-[a-z0-9-]+\b/gi) || [];
        const iconName = tokens.find(token => !['fa-solid', 'fa-regular', 'fa-brands'].includes(token.toLowerCase()));
        return iconName ? iconName.toLowerCase() : '';
    }

    function createCustomSelectIcon(iconName) {
        const safeIconName = getCustomSelectIconName(iconName);
        if (!safeIconName) return null;

        const icon = document.createElement('i');
        icon.className = `fa-solid ${safeIconName} shrink-0`;
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    }

    function createCustomSelectOptionContent(iconName, label) {
        const wrapper = document.createElement('span');
        wrapper.className = 'flex items-center gap-2 truncate';
        const icon = createCustomSelectIcon(iconName);
        if (icon) wrapper.appendChild(icon);

        const labelElement = document.createElement('span');
        labelElement.textContent = label;
        wrapper.appendChild(labelElement);
        return wrapper;
    }

    function createCustomSelectCheck(isSelected) {
        const check = document.createElement('span');
        check.className = `custom-select-check${isSelected ? '' : ' opacity-0'}`;
        check.dataset.selectCheck = '';
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-check text-[10px] text-brand-500';
        icon.setAttribute('aria-hidden', 'true');
        check.appendChild(icon);
        return check;
    }

    function getVisibleCustomSelectOptions(container) {
        return Array.from(container.querySelectorAll('[data-select-option]'))
            .filter(option => !option.classList.contains('custom-select-option-hidden'));
    }

    function setActiveCustomSelectOption(container, option) {
        const trigger = container.querySelector('[data-select-trigger]');
        container.querySelectorAll('[data-select-option]').forEach(candidate => {
            candidate.classList.toggle('custom-select-keyboard-active', candidate === option);
        });
        if (!trigger || !option) return;
        trigger.setAttribute('aria-activedescendant', option.id);
        const searchInput = container.querySelector('[data-select-search]');
        if (searchInput) searchInput.setAttribute('aria-activedescendant', option.id);
        if (typeof option.scrollIntoView === 'function') {
            option.scrollIntoView({ block: 'nearest' });
        }
    }

    function configureCustomSelectAccessibility(container, index) {
        const trigger = container.querySelector('[data-select-trigger]');
        const listbox = container.querySelector('[data-select-options-list]');
        if (!trigger || !listbox) return;

        const containerId = container.id || `custom-select-runtime-${index}`;
        const triggerId = trigger.id || `${containerId}-trigger`;
        const listboxId = listbox.id || `${containerId}-listbox`;
        container.id = containerId;
        trigger.id = triggerId;
        listbox.id = listboxId;
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', listboxId);
        listbox.setAttribute('role', 'listbox');
        listbox.setAttribute('aria-labelledby', triggerId);
        if (container.dataset.selectMultiple === 'true') {
            listbox.setAttribute('aria-multiselectable', 'true');
        }

        const selectedValues = JSON.parse(container.dataset.selectValue || '[]');
        container.querySelectorAll('[data-select-option]').forEach((option, optionIndex) => {
            option.id = option.id || `${listboxId}-option-${optionIndex}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', selectedValues.includes(option.dataset.optionValue) ? 'true' : 'false');
        });

        const selectedOption = findCustomSelectOption(container, selectedValues[0]);
        if (selectedOption) {
            trigger.setAttribute('aria-activedescendant', selectedOption.id);
        }

        const searchInput = container.querySelector('[data-select-search]');
        if (searchInput) searchInput.setAttribute('aria-controls', listboxId);
    }

    function findCustomSelectOption(container, value) {
        return Array.from(container.querySelectorAll('[data-select-option]'))
            .find(option => option.dataset.optionValue === value) || null;
    }

    function renderCustomSelectDisplay(display, option, fallbackValue) {
        const label = option ? (option.dataset.optionLabel || fallbackValue) : fallbackValue;
        const iconName = option ? option.dataset.optionIcon : '';
        const icon = createCustomSelectIcon(iconName);
        display.replaceChildren();

        if (!icon) {
            display.textContent = label;
            return;
        }

        const wrapper = document.createElement('span');
        wrapper.className = 'flex items-center gap-2 min-w-0 truncate';
        wrapper.appendChild(icon);
        const labelElement = document.createElement('span');
        labelElement.className = 'truncate';
        labelElement.textContent = label;
        wrapper.appendChild(labelElement);
        display.appendChild(wrapper);
    }

    function syncCustomSelect(container, skipEvent = false) {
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

        if (firstInp && !skipEvent) {
            firstInp.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const nativeSelect = container._nativeSelect || (container.nextElementSibling?.tagName === 'SELECT' ? container.nextElementSibling : null);
        if (nativeSelect && nativeSelect.tagName === 'SELECT') {
            Array.from(nativeSelect.options).forEach(opt => {
                opt.selected = selectedValues.includes(opt.value);
            });
            if (!isMultiple && selectedValues.length > 0) {
                nativeSelect.value = selectedValues[0];
            }
            if (!skipEvent) {
                const changeEvt = new Event('change', { bubbles: true });
                changeEvt._fromCustomSelect = true;
                nativeSelect.dispatchEvent(changeEvt);
                const inputEvt = new Event('input', { bubbles: true });
                inputEvt._fromCustomSelect = true;
                nativeSelect.dispatchEvent(inputEvt);
                if (typeof nativeSelect.onchange === 'function') {
                    try {
                        nativeSelect.onchange.call(nativeSelect, changeEvt);
                    } catch (_) {}
                }
            }
        }

        container.querySelectorAll('[data-select-option]').forEach(opt => {
            const v = opt.dataset.optionValue;
            const isActive = selectedValues.includes(v);
            const check = opt.querySelector('[data-select-check]');
            if (isActive) {
                opt.classList.add('custom-select-option-active');
                opt.setAttribute('aria-selected', 'true');
                if (check) check.classList.remove('opacity-0');
                if (check) check.classList.add('opacity-100');
            } else {
                opt.classList.remove('custom-select-option-active');
                opt.setAttribute('aria-selected', 'false');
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
                trigger?.classList.add('text-dark-muted');
                trigger?.classList.remove('text-white');
            } else {
                display.className = 'flex flex-wrap gap-1.5 flex-1 min-w-0';
                display.replaceChildren();
                selectedValues.forEach(v => {
                    const opt = findCustomSelectOption(container, v);
                    const label = opt ? opt.dataset.optionLabel : v;
                    const tag = document.createElement('span');
                    tag.className = 'custom-select-tag inline-flex items-center gap-1 bg-brand-600/15 border border-brand-600/40 text-brand-400 text-[11px] font-semibold px-2 py-0.5 rounded-lg';
                    tag.appendChild(document.createTextNode(label));
                    const remove = document.createElement('span');
                    remove.className = 'custom-select-tag-remove cursor-pointer hover:text-white inline-flex items-center';
                    remove.dataset.tagRemove = v;
                    const removeIcon = document.createElement('i');
                    removeIcon.className = 'fa-solid fa-xmark text-[10px] ml-0.5';
                    remove.appendChild(removeIcon);
                    tag.appendChild(remove);
                    display.appendChild(tag);
                });
                trigger?.classList.remove('text-dark-muted');
                trigger?.classList.add('text-white');
            }
        } else {
            if (selectedValues.length === 0) {
                display.textContent = uiText.selectPlaceholder || '';
                trigger?.classList.add('text-dark-muted');
                trigger?.classList.remove('text-white');
            } else {
                const opt = findCustomSelectOption(container, selectedValues[0]);
                renderCustomSelectDisplay(display, opt, selectedValues[0]);
                trigger?.classList.remove('text-dark-muted');
                trigger?.classList.add('text-white');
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
                setCustomSelectOpenState(container, false);
            } else {
                setCustomSelectOpenState(container, true);
                const selected = JSON.parse(container.dataset.selectValue || '[]');
                const activeOption = findCustomSelectOption(container, selected[0]) || getVisibleCustomSelectOptions(container)[0];
                if (activeOption) setActiveCustomSelectOption(container, activeOption);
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
                setCustomSelectOpenState(container, false);
            }

            container.dataset.selectValue = JSON.stringify(selected);
            setActiveCustomSelectOption(container, optionEl);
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
                visibleCount++;
            } else {
                opt.classList.add('custom-select-option-hidden');
            }
        });

        let noResults = container.querySelector('.custom-select-no-results');
        if (visibleCount === 0) {
            if (!noResults) {
                noResults = document.createElement('div');
                noResults.className = 'custom-select-no-results p-3 text-center text-xs text-dark-muted font-medium';
                noResults.textContent = uiText.noOptions || '';
                noResults.setAttribute('role', 'status');
                noResults.setAttribute('aria-live', 'polite');
                const list = container.querySelector('[data-select-options-list]');
                if (list) list.appendChild(noResults);
            }
            noResults.classList.remove('hidden');
        } else if (noResults) {
            noResults.classList.add('hidden');
        }

        const trigger = container.querySelector('[data-select-trigger]');
        const activeId = trigger?.getAttribute('aria-activedescendant');
        const activeOption = activeId ? document.getElementById(activeId) : null;
        if (!activeOption || activeOption.classList.contains('custom-select-option-hidden')) {
            const firstVisibleOption = getVisibleCustomSelectOptions(container)[0];
            if (firstVisibleOption) setActiveCustomSelectOption(container, firstVisibleOption);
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
            const selectName = nativeSelect.name || nativeSelect.id || ('select_' + Math.random().toString(36).slice(2, 8));

            const placeholder = nativeSelect.getAttribute('placeholder') || uiText.selectPlaceholder || '';
            const options = [];
            const selectedValues = [];

            Array.from(nativeSelect.options).forEach(opt => {
                const val = opt.value;
                const label = opt.textContent;
                const icon = getCustomSelectIconName(opt.getAttribute('data-icon'));
                options.push({ value: val, label: label, icon: icon });
                if (opt.selected) {
                    selectedValues.push(val);
                }
            });

            const cleanClasses = (nativeSelect.className || '').replace(/\b(search-filter-select|form-control|form-select|custom-select-native-hidden)\b/g, '').trim();
            const container = document.createElement('div');
            container.className = ('custom-select-container relative ' + cleanClasses).trim();
            container.dataset.customSelect = '';
            container.dataset.selectMultiple = isMultiple ? 'true' : 'false';
            const isSearchable = nativeSelect.dataset.searchable === 'true' || nativeSelect.hasAttribute('data-searchable') || options.length >= 3;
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
            trigger.setAttribute('aria-label', nativeSelect.getAttribute('aria-label') || placeholder);

            const selectedOpt = options.find(o => selectedValues.includes(o.value)) || options[0];
            const displaySpan = document.createElement('span');
            displaySpan.className = 'flex-1 truncate';
            displaySpan.dataset.selectDisplay = '';
            if (selectedOpt) {
                const displayOption = document.createElement('span');
                displayOption.dataset.optionLabel = selectedOpt.label;
                displayOption.dataset.optionIcon = selectedOpt.icon;
                renderCustomSelectDisplay(displaySpan, displayOption, selectedOpt.label);
            } else {
                displaySpan.textContent = placeholder;
            }
            trigger.appendChild(displaySpan);

            const chevron = document.createElement('span');
            chevron.className = 'absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron';
            chevron.appendChild(createCustomSelectIcon('fa-chevron-down'));
            trigger.appendChild(chevron);

            container.appendChild(trigger);

            const dropdown = document.createElement('div');
            dropdown.className = 'custom-select-dropdown hidden absolute z-[99999] w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden';
            dropdown.dataset.selectDropdown = '';

            if (isSearchable) {
                const searchBox = document.createElement('div');
                searchBox.className = 'custom-select-search-wrap p-2.5 border-b border-dark-border';
                const searchWrapper = document.createElement('div');
                searchWrapper.className = 'relative';
                const searchIcon = document.createElement('span');
                searchIcon.className = 'custom-select-search-icon absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none';
                searchIcon.appendChild(createCustomSelectIcon('fa-magnifying-glass'));
                const searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'custom-select-search-input w-full bg-dark-bg border border-dark-border rounded-lg pl-9 pr-3 py-2 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all';
                searchInput.placeholder = uiText.selectSearchPlaceholder || '';
                searchInput.dataset.selectSearch = '';
                searchInput.autocomplete = 'off';
                searchInput.setAttribute('aria-label', uiText.selectSearchPlaceholder || '');
                searchWrapper.append(searchIcon, searchInput);
                searchBox.appendChild(searchWrapper);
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
                if (o.icon) li.dataset.optionIcon = o.icon;
                li.appendChild(createCustomSelectOptionContent(o.icon, o.label));
                li.appendChild(createCustomSelectCheck(isSel));
                ul.appendChild(li);
            });
            dropdown.appendChild(ul);
            container.appendChild(dropdown);

            nativeSelect.classList.add('custom-select-native-hidden');
            nativeSelect.removeAttribute('name');
            nativeSelect.disabled = true;
            nativeSelect.tabIndex = -1;
            nativeSelect.setAttribute('aria-hidden', 'true');
            container._nativeSelect = nativeSelect;
            nativeSelect._customContainer = container;
            nativeSelect.parentNode.insertBefore(container, nativeSelect);
            syncCustomSelect(container, true);

            nativeSelect.addEventListener('focus', () => {
                trigger.focus();
            });

            nativeSelect.addEventListener('change', (e) => {
                if (e._fromCustomSelect) return;
                const newValues = [];
                Array.from(nativeSelect.options).forEach(opt => {
                    if (opt.selected) newValues.push(opt.value);
                });
                if (JSON.stringify(newValues) !== container.dataset.selectValue) {
                    container.dataset.selectValue = JSON.stringify(newValues);
                    syncCustomSelect(container);
                }
            });
        });
    }

    convertNativeSelectsToCustomSelects();
    document.querySelectorAll('[data-custom-select]').forEach(configureCustomSelectAccessibility);

    ['htmx:afterSwap', 'htmx:load', 'turbo:load'].forEach(evtType => {
        document.addEventListener(evtType, () => {
            convertNativeSelectsToCustomSelects();
            document.querySelectorAll('[data-custom-select]').forEach(configureCustomSelectAccessibility);
        });
    });

    try {
        const mutationObserver = new MutationObserver((mutations) => {
            let needsConversion = false;
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType === 1) {
                        if (node.tagName === 'SELECT' && !node.dataset.customSelectConverted) {
                            needsConversion = true;
                            break;
                        }
                        if (node.querySelector && node.querySelector('select:not([data-custom-select-converted])')) {
                            needsConversion = true;
                            break;
                        }
                    }
                }
                if (needsConversion) break;
            }
            if (needsConversion) {
                convertNativeSelectsToCustomSelects();
                document.querySelectorAll('[data-custom-select]').forEach(configureCustomSelectAccessibility);
            }
        });
        if (document.body) {
            mutationObserver.observe(document.body, { childList: true, subtree: true });
        }
    } catch (_) {}

    document.addEventListener('keydown', (e) => {
        const container = e.target.closest('[data-custom-select]');
        if (!container) {
            if (e.key === 'Escape') closeAllCustomSelects(null);
            return;
        }

        const trigger = container.querySelector('[data-select-trigger]');
        const dropdown = container.querySelector('[data-select-dropdown]');
        if (!trigger || !dropdown) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            setCustomSelectOpenState(container, false);
            trigger.focus();
            return;
        }

        if (e.key === 'Tab') {
            setCustomSelectOpenState(container, false);
            return;
        }

        const options = getVisibleCustomSelectOptions(container);
        if (options.length === 0) return;
        const activeId = trigger.getAttribute('aria-activedescendant');
        const activeIndex = Math.max(0, options.findIndex(option => option.id === activeId));

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Home' || e.key === 'End') {
            e.preventDefault();
            setCustomSelectOpenState(container, true);
            const nextIndex = e.key === 'Home'
                ? 0
                : e.key === 'End'
                    ? options.length - 1
                    : e.key === 'ArrowDown'
                        ? Math.min(activeIndex + 1, options.length - 1)
                        : Math.max(activeIndex - 1, 0);
            setActiveCustomSelectOption(container, options[nextIndex]);
            return;
        }

        if (e.key === 'Enter' && !dropdown.classList.contains('hidden')) {
            const activeOption = options.find(option => option.id === activeId);
            if (activeOption) {
                e.preventDefault();
                activeOption.click();
            }
        }
    });

    window.syncCustomSelect = syncCustomSelect;
    window.closeAllCustomSelects = closeAllCustomSelects;
    window.createCustomSelectOptionContent = createCustomSelectOptionContent;
});
