(() => {
    let modal = null;
    let trigger = null;
    let input = null;
    let resultsContainer = null;
    let closeBtn = null;
    let footerCloseBtn = null;
    let filterButtons = [];
    let activeFilter = 'all';
    let debounceTimer = null;
    let selectedIndex = -1;
    let currentItems = [];
    let abortController = null;
    let previousFocusedElement = null;

    const getElements = () => {
        modal = document.getElementById('admin-search-modal');
        trigger = document.getElementById('admin-search-trigger') || document.getElementById('global-search-container');
        input = document.getElementById('admin-search-input');
        resultsContainer = document.getElementById('global-search-results');
        closeBtn = document.getElementById('admin-search-close');
        footerCloseBtn = document.getElementById('admin-search-footer-close');
        filterButtons = modal ? Array.from(modal.querySelectorAll('.admin-search-filter')) : [];
        return Boolean(modal && input && resultsContainer);
    };

    const getUiConfig = () => {
        const dataset = modal?.dataset || {};
        const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
        return {
            searchUrl: dataset.searchUrl || '',
            searching: swalConfig.searching || dataset.searching || '',
            searchFailed: swalConfig.searchFailed || dataset.searchFailed || '',
            searchNoResults: swalConfig.searchNoResults || dataset.searchNoResults || '',
            all: dataset.all || '',
            tools: dataset.tools || '',
            members: dataset.members || '',
            topics: dataset.topics || '',
            categories: dataset.categories || '',
            roles: dataset.roles || '',
            close: dataset.close || '',
        };
    };

    const safeInternalUrl = (value) => {
        try {
            const parsed = new URL(String(value || ''), window.location.origin);
            return parsed.origin === window.location.origin ? parsed.href : '';
        } catch {
            return '';
        }
    };

    const safeIconTokens = (value) => {
        const raw = String(value || 'fa-link').trim();
        const normalized = raw.startsWith('fa-') ? raw : `fa-${raw}`;
        return normalized.split(/\s+/).filter(token => /^fa-[a-z0-9-]+$/.test(token));
    };

    const renderHighlight = (container, text, query) => {
        container.replaceChildren();
        const rawText = String(text || '');
        if (!query) {
            container.textContent = rawText;
            return;
        }
        const lowerText = rawText.toLowerCase();
        const lowerQuery = query.toLowerCase();
        let startIndex = 0;
        let matchIndex = lowerText.indexOf(lowerQuery, startIndex);

        if (matchIndex === -1) {
            container.textContent = rawText;
            return;
        }

        while (matchIndex !== -1) {
            if (matchIndex > startIndex) {
                container.appendChild(document.createTextNode(rawText.substring(startIndex, matchIndex)));
            }
            const strong = document.createElement('strong');
            strong.className = 'admin-search-match';
            strong.textContent = rawText.substring(matchIndex, matchIndex + query.length);
            container.appendChild(strong);

            startIndex = matchIndex + query.length;
            matchIndex = lowerText.indexOf(lowerQuery, startIndex);
        }

        if (startIndex < rawText.length) {
            container.appendChild(document.createTextNode(rawText.substring(startIndex)));
        }
    };

    const normalizeType = (item) => {
        const rawType = String(item.type || '').toLowerCase();
        const rawCat = String(item.type_label || item.category || '').toLowerCase();

        if (rawType === 'tools' || rawType === 'tool' || rawType === 'module' || rawCat.includes('araç') || rawCat.includes('tool') || rawCat.includes('werkzeug')) {
            return 'tools';
        }
        if (rawType === 'user' || rawType === 'member' || rawType === 'members' || rawCat.includes('üye') || rawCat.includes('member') || rawCat.includes('mitglied')) {
            return 'members';
        }
        if (rawType === 'category' || rawType === 'categories' || rawCat.includes('kategori') || rawCat.includes('category')) {
            return 'categories';
        }
        if (rawType === 'role' || rawType === 'roles' || rawCat.includes('rol') || rawCat.includes('role')) {
            return 'roles';
        }
        return 'topics';
    };

    const openModal = () => {
        if (!getElements()) return;
        previousFocusedElement = document.activeElement;
        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.classList.add('admin-scroll-locked');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'true');
        }
        input.value = '';
        selectedIndex = -1;
        currentItems = [];
        activeFilter = 'all';
        updateFilterTabs();
        renderSkeleton();
        performSearch('');
        requestAnimationFrame(() => {
            input.focus();
        });
    };

    const closeModal = () => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.hidden = true;
        document.body.classList.remove('admin-scroll-locked');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
        if (input) input.value = '';
        if (resultsContainer) resultsContainer.replaceChildren();
        selectedIndex = -1;
        currentItems = [];
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        if (previousFocusedElement && typeof previousFocusedElement.focus === 'function') {
            previousFocusedElement.focus();
        }
    };

    const updateFilterTabs = () => {
        filterButtons.forEach(btn => {
            const filter = btn.dataset.filter || 'all';
            const isActive = filter === activeFilter;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
    };

    const renderSkeleton = () => {
        if (!resultsContainer) return;
        resultsContainer.replaceChildren();
        const wrapper = document.createElement('div');
        wrapper.className = 'admin-search-skeleton';
        wrapper.setAttribute('aria-busy', 'true');
        for (let i = 0; i < 4; i++) {
            const item = document.createElement('div');
            item.className = 'admin-search-skeleton-item';
            wrapper.appendChild(item);
        }
        resultsContainer.appendChild(wrapper);
    };

    const renderStatus = (text, isError = false) => {
        if (!resultsContainer) return;
        resultsContainer.replaceChildren();
        const wrapper = document.createElement('div');
        wrapper.className = `admin-search-status ${isError ? 'admin-search-status--error' : ''}`;
        const label = document.createElement('span');
        label.textContent = text || '';
        wrapper.appendChild(label);
        resultsContainer.appendChild(wrapper);
    };

    const getFilteredItems = () => {
        if (activeFilter === 'all') {
            return currentItems;
        }
        return currentItems.filter(item => item.normalizedType === activeFilter);
    };

    const renderResults = () => {
        if (!resultsContainer) return;
        const items = getFilteredItems();
        const query = input?.value.trim() || '';

        if (items.length === 0) {
            const cfg = getUiConfig();
            const emptyText = query.length >= 2
                ? cfg.searchNoResults.replace(':query', query)
                : cfg.searchNoResults.replace('":query"', '').trim();
            renderStatus(emptyText || cfg.searchNoResults || '');
            return;
        }

        const list = document.createElement('div');
        list.className = 'admin-search-list';

        items.forEach((item, index) => {
            const link = document.createElement('a');
            link.href = safeInternalUrl(item.url);
            link.className = `admin-search-item ${index === selectedIndex ? 'active-keyboard-item' : ''}`;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', index === selectedIndex ? 'true' : 'false');
            link.dataset.index = String(index);

            const content = document.createElement('div');
            content.className = 'admin-search-item__content';

            const iconBox = document.createElement('span');
            iconBox.className = 'admin-search-item__icon-box';
            const icon = document.createElement('i');
            icon.classList.add('fa-solid', ...safeIconTokens(item.icon));
            iconBox.appendChild(icon);

            const textWrap = document.createElement('div');
            textWrap.className = 'admin-search-item__text-wrap';

            const title = document.createElement('span');
            title.className = 'admin-search-item__title';
            renderHighlight(title, item.title, query);
            textWrap.appendChild(title);

            content.append(iconBox, textWrap);

            const badge = document.createElement('span');
            badge.className = 'admin-search-item__badge';
            badge.textContent = item.type_label || item.normalizedType;

            link.append(content, badge);

            link.addEventListener('mouseenter', () => {
                selectedIndex = index;
                updateSelectionHighlight();
            });

            link.addEventListener('click', (e) => {
                const targetUrl = safeInternalUrl(item.url);
                if (!targetUrl) {
                    e.preventDefault();
                    return;
                }
                closeModal();
            });

            list.appendChild(link);
        });

        resultsContainer.replaceChildren(list);
    };

    const updateSelectionHighlight = () => {
        if (!resultsContainer) return;
        const items = resultsContainer.querySelectorAll('.admin-search-item');
        items.forEach((el, idx) => {
            const isSelected = idx === selectedIndex;
            el.classList.toggle('active-keyboard-item', isSelected);
            el.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            if (isSelected && typeof el.scrollIntoView === 'function') {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    };

    const performSearch = async (query) => {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        const cfg = getUiConfig();
        const searchUrl = cfg.searchUrl;
        const separator = searchUrl.includes('?') ? '&' : '?';
        const endpoint = `${searchUrl}${separator}q=${encodeURIComponent(query)}`;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(endpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                signal: abortController.signal
            });

            if (!res.ok) {
                renderStatus(cfg.searchFailed, true);
                return;
            }

            const data = await res.json();
            const payload = data.data || data;
            const rawResults = Array.isArray(payload.results)
                ? payload.results
                : (Array.isArray(payload) ? payload : []);

            currentItems = rawResults.map(item => ({
                title: String(item.title || item.name || item.username || ''),
                url: item.url || '#',
                icon: item.icon || 'fa-link',
                type_label: item.type_label || item.category || '',
                type: item.type || 'tools',
                normalizedType: normalizeType(item),
            }));

            selectedIndex = currentItems.length > 0 ? 0 : -1;
            renderResults();
        } catch (e) {
            if (e?.name === 'AbortError') return;
            renderStatus(cfg.searchFailed, true);
        }
    };

    const handleInput = () => {
        clearTimeout(debounceTimer);
        const query = input.value.trim();
        selectedIndex = -1;

        if (query.length === 1) {
            return;
        }

        renderSkeleton();

        if (query.length === 0) {
            performSearch('');
            return;
        }

        debounceTimer = setTimeout(() => {
            performSearch(query);
        }, 200);
    };

    const handleKeydown = (e) => {
        const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
        const isTriggerKey = (isMac ? e.metaKey : e.ctrlKey) && e.key.toLowerCase() === 'k';

        if (isTriggerKey) {
            e.preventDefault();
            if (modal && !modal.hidden && modal.classList.contains('is-open')) {
                closeModal();
            } else {
                openModal();
            }
            return;
        }

        if (!modal || modal.hidden || !modal.classList.contains('is-open')) {
            return;
        }

        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }

        const items = getFilteredItems();
        if (items.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            selectedIndex = (selectedIndex + 1) % items.length;
            updateSelectionHighlight();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateSelectionHighlight();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const targetIndex = selectedIndex >= 0 ? selectedIndex : 0;
            const targetItem = items[targetIndex];
            if (targetItem) {
                const targetUrl = safeInternalUrl(targetItem.url);
                if (targetUrl) {
                    closeModal();
                    if (window.AdminSpaNavigation && typeof window.AdminSpaNavigation.visit === 'function') {
                        window.AdminSpaNavigation.visit(targetUrl);
                    } else {
                        window.location.href = targetUrl;
                    }
                }
            }
        }
    };

    const init = () => {
        if (!getElements()) return;

        if (trigger) {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                openModal();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        if (footerCloseBtn) {
            footerCloseBtn.addEventListener('click', closeModal);
        }

        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal();
                }
            });
        }

        if (input) {
            input.addEventListener('input', handleInput);
        }

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                activeFilter = btn.dataset.filter || 'all';
                selectedIndex = 0;
                updateFilterTabs();
                renderResults();
            });
        });

        if (typeof window !== 'undefined' && typeof window._adminSearchCleanup === 'function') {
            window._adminSearchCleanup();
        }
        const onKeydown = handleKeydown;
        document.addEventListener('keydown', onKeydown);
        if (typeof window !== 'undefined') {
            window._adminSearchCleanup = () => {
                document.removeEventListener('keydown', onKeydown);
            };
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
