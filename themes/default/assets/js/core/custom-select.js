const getUiTexts = () => {
    const swalDataset = (typeof document !== 'undefined' && document.querySelector('[data-swal-config]')?.dataset) || {};
    const appConfig = (typeof window !== 'undefined' && window.__appConfig?.i18n) || {};
    return {
        selectPlaceholder: swalDataset.selectPlaceholder || appConfig.select || '',
        selectSearchPlaceholder: swalDataset.selectSearchPlaceholder || appConfig.search || '',
        noOptions: swalDataset.noOptions || appConfig.noOptions || '',
        clear: swalDataset.clear || appConfig.clear || '',
        selectedTemplate: swalDataset.selectedTemplate || appConfig.selectedTemplate || ':count',
    };
};

const interpolate = (template, values) => {
    if (typeof window !== 'undefined' && window.AdminUtils?.interpolate) {
        return window.AdminUtils.interpolate(template, values);
    }
    return Object.entries(values || {}).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );
};

export function setCustomSelectOpenState(container, isOpen) {
    if (!container) return;
    const dropdown = container.querySelector('[data-select-dropdown]');
    const trigger = container.querySelector('[data-select-trigger]');

    if (isOpen) {
        if (trigger && dropdown) {
            const triggerRect = trigger.getBoundingClientRect();
            const viewportHeight = (typeof window !== 'undefined' && window.innerHeight) || document.documentElement?.clientHeight || 800;
            const spaceBelow = viewportHeight - triggerRect.bottom;
            const spaceAbove = triggerRect.top;
            const estimatedHeight = dropdown.offsetHeight || 240;
            const openUpwards = spaceBelow < estimatedHeight && spaceAbove > spaceBelow;
            if (openUpwards) {
                container.classList.add('custom-select--dropup');
            } else {
                container.classList.remove('custom-select--dropup');
            }

            if (container.dataset.selectOverlay === 'popover') {
                if (typeof dropdown.showPopover === 'function') {
                    dropdown.setAttribute('popover', 'manual');
                    try {
                        dropdown.showPopover();
                    } catch (_) {}
                }
                const popoverTop = openUpwards ? Math.max(8, triggerRect.top - estimatedHeight - 4) : triggerRect.bottom + 4;
                const popoverRules = {
                    position: 'fixed',
                    top: popoverTop + 'px',
                    left: triggerRect.left + 'px',
                    width: triggerRect.width + 'px',
                    'z-index': container.closest('.profile-mod-modal, [role="dialog"]') ? '99999' : '800'
                };
                if (window.CspStyleRegistry && typeof window.CspStyleRegistry.apply === 'function') {
                    window.CspStyleRegistry.apply(dropdown, popoverRules);
                }
            }
        }
        if (dropdown) {
            dropdown.classList.remove('hidden');
        }
        container.classList.add('custom-select-open');
        document.body?.classList.add('has-custom-select-open');
        const modalAncestor = container.closest('.profile-mod-modal, [role="dialog"]');
        if (modalAncestor) {
            modalAncestor.classList.add('has-custom-select-open');
            const modalBody = modalAncestor.querySelector('.profile-mod-modal__body');
            if (modalBody) {
                modalBody.classList.add('has-custom-select-open');
            }
        }
        const boundarySelector = 'body, html, main, #main-content, .site-main, .site-container, .layout-sidebar, .layout-sidebar__content, .admin-shell, .admin-main-column, .admin-main-content, header, .site-header, .admin-header, #sidebar-header-wrapper, #mybb-nav-wrapper, nav, aside, .profile-mod-modal, [role="dialog"], .modal, .admin-modal';
        let parentEl = container.parentElement;
        while (parentEl && parentEl !== document.body && parentEl.nodeType === 1 && !parentEl.matches(boundarySelector)) {
            const isFixed = typeof window !== 'undefined' && window.getComputedStyle ? window.getComputedStyle(parentEl).position === 'fixed' : false;
            if (!isFixed) {
                parentEl.classList.add('custom-select-parent-open');
            }
            parentEl = parentEl.parentElement;
        }
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
    } else {
        if (container.dataset.selectOverlay === 'popover') {
            if (typeof dropdown?.hidePopover === 'function') {
                try {
                    dropdown.hidePopover();
                } catch (_) {}
            }
            if (dropdown && window.CspStyleRegistry && typeof window.CspStyleRegistry.clear === 'function') {
                window.CspStyleRegistry.clear(dropdown);
            }
        }
        container.classList.remove('custom-select--dropup');
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
        container.classList.remove('custom-select-open');
        const modalAncestor = container.closest('.profile-mod-modal, [role="dialog"]');
        if (modalAncestor && !modalAncestor.querySelector('.custom-select-container.custom-select-open')) {
            modalAncestor.classList.remove('has-custom-select-open');
            const modalBody = modalAncestor.querySelector('.profile-mod-modal__body');
            if (modalBody) {
                modalBody.classList.remove('has-custom-select-open');
            }
        }
        let parentEl = container.parentElement;
        while (parentEl && parentEl !== document.body && parentEl.nodeType === 1 && !parentEl.matches('body, html')) {
            if (!parentEl.querySelector('.custom-select-container.custom-select-open')) {
                parentEl.classList.remove('custom-select-parent-open');
            }
            parentEl = parentEl.parentElement;
        }
        if (!document.querySelector('.custom-select-container.custom-select-open')) {
            document.body?.classList.remove('has-custom-select-open');
        }
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }
}

export function closeAllCustomSelects(except = null) {
    document.querySelectorAll('[data-custom-select]').forEach(container => {
        if (container === except) return;
        setCustomSelectOpenState(container, false);
    });
}

export function getCustomSelectIconName(value) {
    const tokens = String(value || '').match(/\bfa-[a-z0-9-]+\b/gi) || [];
    const iconName = tokens.find(token => !['fa-solid', 'fa-regular', 'fa-brands'].includes(token.toLowerCase()));
    return iconName ? iconName.toLowerCase() : '';
}

export function createCustomSelectIcon(iconName) {
    const safeIconName = getCustomSelectIconName(iconName);
    if (!safeIconName) return null;

    const icon = document.createElement('i');
    icon.className = `fa-solid ${safeIconName}`;
    icon.setAttribute('aria-hidden', 'true');
    return icon;
}

export function createCustomSelectOptionContent(iconName, label) {
    const wrapper = document.createElement('span');
    wrapper.className = 'custom-select-option__label';
    const icon = createCustomSelectIcon(iconName);
    if (icon) wrapper.appendChild(icon);

    const labelElement = document.createElement('span');
    labelElement.textContent = label;
    wrapper.appendChild(labelElement);
    return wrapper;
}

export function createCustomSelectCheck(isSelected) {
    const check = document.createElement('span');
    check.className = `custom-select-check${isSelected ? ' is-selected' : ''}`;
    check.dataset.selectCheck = '';
    const icon = document.createElement('i');
    icon.className = 'fa-solid fa-check';
    icon.setAttribute('aria-hidden', 'true');
    check.appendChild(icon);
    return check;
}

export function getVisibleCustomSelectOptions(container) {
    return Array.from(container.querySelectorAll('[data-select-option]'))
        .filter(option => !option.classList.contains('custom-select-option-hidden'));
}

export function setActiveCustomSelectOption(container, option) {
    const trigger = container.querySelector('[data-select-trigger]');
    container.querySelectorAll('[data-select-option]').forEach(candidate => {
        candidate.classList.toggle('custom-select-keyboard-active', candidate === option);
    });
    if (!trigger || !option) return;
    trigger.setAttribute('aria-activedescendant', option.id);
    const searchInput = container.querySelector('[data-select-search]');
    if (searchInput) searchInput.setAttribute('aria-activedescendant', option.id);

    const list = option.closest('[data-select-options-list]');
    if (list) {
        const optionTop = option.offsetTop;
        const optionBottom = optionTop + option.offsetHeight;
        const listScrollTop = list.scrollTop;
        const listHeight = list.clientHeight;
        if (optionTop < listScrollTop) {
            list.scrollTop = optionTop;
        } else if (optionBottom > listScrollTop + listHeight) {
            list.scrollTop = optionBottom - listHeight;
        }
    }
}

export function configureCustomSelectAccessibility(container, index) {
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

export function findCustomSelectOption(container, value) {
    return Array.from(container.querySelectorAll('[data-select-option]'))
        .find(option => option.dataset.optionValue === value) || null;
}

export function renderCustomSelectDisplay(display, option, fallbackValue) {
    const label = option ? (option.dataset.optionLabel || fallbackValue) : fallbackValue;
    const iconName = option ? option.dataset.optionIcon : '';
    const icon = createCustomSelectIcon(iconName);
    display.replaceChildren();

    const trigger = display.closest('[data-select-trigger]');
    if (trigger && label) {
        trigger.title = label;
    }

    if (!icon) {
        display.textContent = label;
        return;
    }

    const wrapper = document.createElement('span');
    wrapper.className = 'custom-select-display__content';
    wrapper.appendChild(icon);
    const labelElement = document.createElement('span');
    labelElement.className = 'custom-select-display__text';
    labelElement.textContent = label;
    wrapper.appendChild(labelElement);
    display.appendChild(wrapper);
}

export function syncCustomSelect(container, skipEvent = false) {
    if (!container || container._isSyncing) return;
    container._isSyncing = true;
    try {
        const uiText = getUiTexts();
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

        const nativeSelect = container._nativeSelect || (container.nextElementSibling?.tagName === 'SELECT' ? container.nextElementSibling : null);
        if (firstInp && !skipEvent && !nativeSelect) {
            firstInp.dispatchEvent(new Event('change', { bubbles: true }));
        }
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
                if (check) check.classList.add('is-selected');
            } else {
                opt.classList.remove('custom-select-option-active');
                opt.setAttribute('aria-selected', 'false');
                if (check) check.classList.remove('is-selected');
            }
        });

        const display = container.querySelector('[data-select-display]');
        const trigger = container.querySelector('[data-select-trigger]');
        if (!display) return;

        if (isMultiple) {
            if (selectedValues.length === 0) {
                display.textContent = uiText.selectPlaceholder || '';
                display.className = 'custom-select-display';
                trigger?.classList.remove('custom-select-trigger--selected');
            } else {
                display.className = 'custom-select-display custom-select-display--multiple';
                display.replaceChildren();
                selectedValues.forEach(v => {
                    const opt = findCustomSelectOption(container, v);
                    const label = opt ? opt.dataset.optionLabel : v;
                    const tag = document.createElement('span');
                    tag.className = 'custom-select-tag';
                    tag.appendChild(document.createTextNode(label));
                    const remove = document.createElement('span');
                    remove.className = 'custom-select-tag-remove';
                    remove.dataset.tagRemove = v;
                    const removeIcon = document.createElement('i');
                    removeIcon.className = 'fa-solid fa-xmark';
                    remove.appendChild(removeIcon);
                    tag.appendChild(remove);
                    display.appendChild(tag);
                });
                trigger?.classList.add('custom-select-trigger--selected');
            }
        } else {
            if (selectedValues.length === 0) {
                display.textContent = uiText.selectPlaceholder || '';
                trigger?.classList.remove('custom-select-trigger--selected');
            } else {
                const opt = findCustomSelectOption(container, selectedValues[0]);
                renderCustomSelectDisplay(display, opt, selectedValues[0]);
                trigger?.classList.add('custom-select-trigger--selected');
            }
        }

        const countEl = container.querySelector('[data-select-count]');
        if (countEl) {
            countEl.textContent = interpolate(uiText.selectedTemplate, { count: selectedValues.length });
        }
    } finally {
        container._isSyncing = false;
    }
}

export const trNormalize = (str) => String(str || '')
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

export function filterCustomSelectOptions(searchInput) {
    if (!searchInput) return;
    const container = searchInput.closest('[data-custom-select]');
    if (!container) return;

    const uiText = getUiTexts();
    const rawQ = searchInput.value || '';
    const qNorm = trNormalize(rawQ);
    let visibleCount = 0;

    const clearBtn = container.querySelector('[data-select-search-clear]');
    if (clearBtn) {
        if (rawQ.length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
        }
    }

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
            noResults.className = 'custom-select-no-results';
            noResults.setAttribute('role', 'status');
            noResults.setAttribute('aria-live', 'polite');
            const list = container.querySelector('[data-select-options-list]');
            if (list) list.appendChild(noResults);
        }
        noResults.replaceChildren();
        const noResultsIcon = createCustomSelectIcon('fa-magnifying-glass');
        if (noResultsIcon) noResults.appendChild(noResultsIcon);
        const noResultsSpan = document.createElement('span');
        noResultsSpan.textContent = uiText.noOptions || '';
        noResults.appendChild(noResultsSpan);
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

export function updateCustomSelectOptionsFromNative(container, nativeSelect) {
    if (!container || !nativeSelect) return;
    const isMultiple = nativeSelect.multiple;
    const uiText = getUiTexts();
    const placeholder = nativeSelect.getAttribute('placeholder') || uiText.selectPlaceholder || '';
    const options = [];
    const selectedValues = [];

    Array.from(nativeSelect.options).forEach(opt => {
        const val = opt.value;
        const label = opt.textContent;
        const icon = getCustomSelectIconName(opt.getAttribute('data-icon'));
        const rawLevel = opt.getAttribute('data-level') || opt.getAttribute('data-depth');
        let level = rawLevel ? parseInt(rawLevel, 10) : 0;
        if (!level && label) {
            const match = label.match(/^(?:—|\s|-){2,}/);
            if (match) {
                level = Math.min(Math.floor(match[0].length / 2) || 1, 4);
            }
        }
        options.push({ value: val, label: label, icon: icon, level: level });
        if (opt.selected) {
            selectedValues.push(val);
        }
    });

    const isSearchable = nativeSelect.dataset.searchable === 'true' || nativeSelect.hasAttribute('data-searchable') || options.length >= 3;
    container.dataset.selectSearchable = isSearchable ? 'true' : 'false';
    container.dataset.selectOptions = JSON.stringify(options.map(o => ({ value: o.value, label: o.label })));

    let currentSelected = JSON.parse(container.dataset.selectValue || '[]');
    if (currentSelected.length === 0 || !options.some(o => currentSelected.includes(o.value))) {
        container.dataset.selectValue = JSON.stringify(selectedValues);
    }

    const ul = container.querySelector('[data-select-options-list]');
    if (ul) {
        ul.replaceChildren();
        const activeValues = JSON.parse(container.dataset.selectValue || '[]');
        options.forEach(o => {
            const li = document.createElement('li');
            const isSel = activeValues.includes(o.value);
            const levelClass = o.level ? ` custom-select-option--level-${o.level}` : '';
            li.className = 'custom-select-option ' + (isSel ? 'custom-select-option-active' : '') + levelClass;
            li.dataset.selectOption = '';
            li.dataset.optionValue = o.value;
            li.dataset.optionLabel = o.label;
            if (o.level) li.dataset.optionLevel = String(o.level);
            if (o.icon) li.dataset.optionIcon = o.icon;
            li.appendChild(createCustomSelectOptionContent(o.icon, o.label));
            li.appendChild(createCustomSelectCheck(isSel));
            ul.appendChild(li);
        });
    }

    syncCustomSelect(container, true);
}

export function refreshCustomSelect(selectElement) {
    if (!selectElement) return;
    const container = selectElement._customContainer || (selectElement.previousElementSibling?.classList?.contains('custom-select-container') ? selectElement.previousElementSibling : null);
    if (container) {
        updateCustomSelectOptionsFromNative(container, selectElement);
    }
}

export function convertNativeSelectsToCustomSelects(root = document) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    const uiText = getUiTexts();

    scope.querySelectorAll('select:not([data-custom-select-converted])').forEach(nativeSelect => {
        if (nativeSelect.closest('[data-custom-select]') ||
            nativeSelect.classList.contains('swal2-select') ||
            nativeSelect.hasAttribute('data-no-custom-select')) {
            return;
        }
        nativeSelect.dataset.customSelectConverted = 'true';

        const isMultiple = nativeSelect.multiple;
        const selectName = nativeSelect.name || nativeSelect.id || ('select_' + Math.random().toString(36).slice(2, 8));

        const placeholder = nativeSelect.getAttribute('placeholder') || uiText.selectPlaceholder || '';
        const options = [];
        const selectedValues = [];

        Array.from(nativeSelect.options).forEach(opt => {
            const val = opt.value;
            const label = opt.textContent.trim();
            const icon = getCustomSelectIconName(opt.getAttribute('data-icon'));
            const rawLevel = opt.getAttribute('data-level') || opt.getAttribute('data-depth');
            let level = rawLevel ? parseInt(rawLevel, 10) : 0;
            if (!level && label) {
                const match = label.match(/^(?:—|-|\u00a0)+/);
                if (match) {
                    level = Math.min(Math.floor(match[0].replace(/\s+/g, '').length / 2) || 1, 4);
                }
            }
            options.push({ value: val, label: label, icon: icon, level: level });
            if (opt.selected) {
                selectedValues.push(val);
            }
        });

        const cleanClasses = (nativeSelect.className || '').replace(/\b(search-filter-select|form-control|form-select|custom-select-native-hidden|profile-mod-field__select|input-with-icon|media-discovery-select|media-filter-select|tier-field-select)\b/g, '').trim();
        const container = document.createElement('div');
        container.className = ('custom-select-container ' + cleanClasses).trim();
        container.dataset.customSelect = '';
        container.dataset.selectMultiple = isMultiple ? 'true' : 'false';
        const isSearchable = nativeSelect.dataset.searchable === 'true' || nativeSelect.hasAttribute('data-searchable') || options.length >= 3;
        container.dataset.selectSearchable = isSearchable ? 'true' : 'false';
        container.dataset.selectOptions = JSON.stringify(options.map(o => ({ value: o.value, label: o.label })));
        container.dataset.selectValue = JSON.stringify(selectedValues);
        container.dataset.selectName = selectName;
        if (nativeSelect.dataset.selectOverlay) {
            container.dataset.selectOverlay = nativeSelect.dataset.selectOverlay;
        }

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
        trigger.className = 'custom-select-trigger custom-select-trigger--selected';
        trigger.dataset.selectTrigger = '';
        trigger.setAttribute('aria-label', nativeSelect.getAttribute('aria-label') || placeholder);

        const selectedOpt = options.find(o => selectedValues.includes(o.value)) || options[0];
        const displaySpan = document.createElement('span');
        displaySpan.className = 'custom-select-display';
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
        chevron.className = 'custom-select-chevron';
        chevron.appendChild(createCustomSelectIcon('fa-chevron-down'));
        trigger.appendChild(chevron);

        container.appendChild(trigger);

        const dropdown = document.createElement('div');
        dropdown.className = 'custom-select-dropdown hidden';
        dropdown.dataset.selectDropdown = '';

        if (isSearchable) {
            const searchBox = document.createElement('div');
            searchBox.className = 'custom-select-search-wrap';
            const searchWrapper = document.createElement('div');
            searchWrapper.className = 'custom-select-search-wrap__inner';
            const searchIcon = document.createElement('span');
            searchIcon.className = 'custom-select-search-wrap__icon';
            searchIcon.appendChild(createCustomSelectIcon('fa-magnifying-glass'));
            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'custom-select-search';
            searchInput.placeholder = uiText.selectSearchPlaceholder || '';
            searchInput.dataset.selectSearch = '';
            searchInput.autocomplete = 'off';
            searchInput.setAttribute('aria-label', uiText.selectSearchPlaceholder || placeholder || 'Search');
            const searchClearBtn = document.createElement('button');
            searchClearBtn.type = 'button';
            searchClearBtn.className = 'custom-select-search-clear hidden';
            searchClearBtn.dataset.selectSearchClear = '';
            searchClearBtn.setAttribute('aria-label', uiText.clear || 'Clear');
            searchClearBtn.tabIndex = -1;
            const clearIcon = createCustomSelectIcon('fa-xmark') || createCustomSelectIcon('fa-circle-xmark');
            if (clearIcon) searchClearBtn.appendChild(clearIcon);
            searchWrapper.append(searchIcon, searchInput, searchClearBtn);
            searchBox.appendChild(searchWrapper);
            dropdown.appendChild(searchBox);
        }

        const ul = document.createElement('ul');
        ul.className = 'custom-select-options';
        ul.dataset.selectOptionsList = '';

        options.forEach(o => {
            const li = document.createElement('li');
            const isSel = selectedValues.includes(o.value);
            const levelClass = o.level ? ` custom-select-option--level-${o.level}` : '';
            li.className = 'custom-select-option ' + (isSel ? 'custom-select-option-active' : '') + levelClass;
            li.dataset.selectOption = '';
            li.dataset.optionValue = o.value;
            li.dataset.optionLabel = o.label;
            if (o.level) li.dataset.optionLevel = String(o.level);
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
        nativeSelect.parentNode?.insertBefore(container, nativeSelect);

        if (options.length > 0 && typeof document !== 'undefined') {
            try {
                let maxTextWidth = 0;
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                if (ctx) {
                    ctx.font = '13px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
                    options.forEach(o => {
                        if (o.label) {
                            const w = ctx.measureText(o.label).width;
                            if (w > maxTextWidth) maxTextWidth = w;
                        }
                    });
                }
                if (maxTextWidth > 0) {
                    const calculatedMinWidth = Math.ceil(maxTextWidth + 56);
                    if (container.closest('.threads-toolbar__filters') || nativeSelect.closest('.threads-toolbar__filters')) {
                        container.style.minWidth = calculatedMinWidth + 'px';
                    }
                }
            } catch (_) {}
        }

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

        if (typeof MutationObserver !== 'undefined') {
            const optionsObserver = new MutationObserver(() => {
                updateCustomSelectOptionsFromNative(container, nativeSelect);
            });
            optionsObserver.observe(nativeSelect, { childList: true });
            container._optionsObserver = optionsObserver;
        }
    });
}

export function initCustomSelects(root = document) {
    if (typeof window === 'undefined') return;

    if (!window.__customSelectEventsBound) {
        window.__customSelectEventsBound = true;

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

            const searchClear = e.target.closest('[data-select-search-clear]');
            if (searchClear) {
                e.stopPropagation();
                const searchWrap = searchClear.closest('.custom-select-search-wrap');
                const searchInput = searchWrap?.querySelector('[data-select-search]');
                if (searchInput) {
                    searchInput.value = '';
                    filterCustomSelectOptions(searchInput);
                    searchInput.focus();
                }
                return;
            }

            if (!e.target.closest('[data-custom-select]')) {
                closeAllCustomSelects(null);
            }
        });

        ['input', 'keyup', 'change', 'search'].forEach(evtType => {
            document.addEventListener(evtType, (e) => {
                const searchInput = e.target.closest('[data-select-search]');
                if (searchInput) {
                    filterCustomSelectOptions(searchInput);
                }
            });
        });

        ['htmx:after:swap', 'htmx:after:init'].forEach(evtType => {
            document.addEventListener(evtType, (e) => {
                const target = (e.detail?.ctx?.target ?? e.target) || e.target || document;
                convertNativeSelectsToCustomSelects(target);
                (target.querySelectorAll ? target : document).querySelectorAll('[data-custom-select]').forEach(configureCustomSelectAccessibility);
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
                    convertNativeSelectsToCustomSelects(document);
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

        window.addEventListener('resize', () => {
            closeAllCustomSelects(null);
        }, { passive: true });
    }

    convertNativeSelectsToCustomSelects(root);
    (root.querySelectorAll ? root : document).querySelectorAll('[data-custom-select]').forEach(configureCustomSelectAccessibility);

    window.syncCustomSelect = syncCustomSelect;
    window.closeAllCustomSelects = closeAllCustomSelects;
    window.createCustomSelectOptionContent = createCustomSelectOptionContent;
    window.refreshCustomSelect = refreshCustomSelect;
    window.updateCustomSelectOptionsFromNative = updateCustomSelectOptionsFromNative;
    window.initCustomSelects = initCustomSelects;
}

export default initCustomSelects;
