document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('global-search-container');
    const input = document.getElementById('global-search-input') || container?.querySelector('input[name="q"]');
    const resultsContainer = document.getElementById('global-search-results');
    if (!input || !resultsContainer) return;

    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};
    const interpolate = (template, values) => Object.entries(values).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        template || ''
    );
    const safeInternalUrl = (value) => {
        try {
            const parsed = new URL(String(value || ''), window.location.origin);
            return parsed.origin === window.location.origin ? parsed.href : '';
        } catch {
            return '';
        }
    };
    const safeIconTokens = (value) => String(value || 'fa-circle')
        .split(/\s+/)
        .filter(token => /^fa-[a-z0-9-]+$/.test(token));

    let debounceTimer = null;
    let selectedIndex = -1;

    function hideResults() {
        resultsContainer.classList.add('hidden');
        resultsContainer.replaceChildren();
    }

    function renderStatus(text, isError = false, showSpinner = false) {
        const wrapper = document.createElement('div');
        wrapper.className = `p-4 text-center text-xs flex items-center justify-center gap-2 ${isError ? 'text-rose-400' : 'text-dark-muted'}`;
        if (showSpinner) {
            const spinner = document.createElement('i');
            spinner.className = 'fa-solid fa-spinner fa-spin text-brand-600';
            wrapper.appendChild(spinner);
        }
        const label = document.createElement('span');
        label.textContent = text || '';
        wrapper.appendChild(label);
        resultsContainer.replaceChildren(wrapper);
    }

    function renderResults(items) {
        const list = document.createElement('div');
        list.className = 'p-2 space-y-1';
        list.dataset.searchList = '';

        items.forEach((item, index) => {
            const link = document.createElement('a');
            link.href = safeInternalUrl(item.url);
            link.className = 'search-result-item flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-xs transition-colors hover:bg-brand-600/10 group';
            link.dataset.index = String(index);

            const content = document.createElement('div');
            content.className = 'flex items-center gap-2.5 overflow-hidden flex-1';
            const iconBox = document.createElement('span');
            iconBox.className = 'w-7 h-7 rounded-lg bg-brand-600/15 border border-brand-600/30 flex items-center justify-center text-brand-500 text-xs flex-shrink-0 group-hover:bg-brand-600 group-hover:text-white transition-all';
            const icon = document.createElement('i');
            icon.classList.add('fa-solid', ...safeIconTokens(item.icon));
            iconBox.appendChild(icon);
            const title = document.createElement('span');
            title.className = 'text-white font-medium truncate';
            title.textContent = item.title || '';
            content.append(iconBox, title);

            const type = document.createElement('span');
            type.className = 'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-white/5 text-dark-muted group-hover:bg-brand-600/20 group-hover:text-brand-400 flex-shrink-0';
            type.textContent = item.type_label || '';
            link.append(content, type);
            list.appendChild(link);
        });

        resultsContainer.replaceChildren(list);
    }

    function updateKeyboardSelection() {
        const items = resultsContainer.querySelectorAll('.search-result-item');
        items.forEach((item, index) => {
            item.classList.toggle('active-keyboard-item', index === selectedIndex);
            if (index === selectedIndex) {
                item.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    resultsContainer.classList.add('hidden');
    resultsContainer.replaceChildren();

    const hideForShortQuery = () => {
        if (input.value.trim().length < 2) {
            hideResults();
        }
    };
    input.addEventListener('focus', hideForShortQuery);
    input.addEventListener('click', hideForShortQuery);
    input.addEventListener('input', () => {
        const query = input.value.trim();
        clearTimeout(debounceTimer);
        selectedIndex = -1;

        if (query.length < 2) {
            hideResults();
            return;
        }

        resultsContainer.classList.remove('hidden');
        renderStatus(uiText.searching, false, true);
        debounceTimer = setTimeout(async () => {
            const currentQuery = input.value.trim();
            if (currentQuery.length < 2) {
                hideResults();
                return;
            }

            const searchUrl = container?.dataset.searchUrl || input.dataset.searchUrl || '';
            if (searchUrl === '') {
                renderStatus(uiText.searchFailed, true);
                return;
            }

            try {
                const separator = searchUrl.includes('?') ? '&' : '?';
                const response = await fetch(`${searchUrl}${separator}q=${encodeURIComponent(currentQuery)}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                if (!response.ok) throw new Error(String(response.status));
                const responseBody = await response.json();
                const payload = responseBody.data || responseBody;
                const items = Array.isArray(payload.results) ? payload.results : [];
                if (input.value.trim() !== currentQuery) return;
                if (items.length === 0) {
                    renderStatus(interpolate(uiText.searchNoResults, { query: currentQuery }));
                    return;
                }
                renderResults(items);
            } catch {
                renderStatus(uiText.searchFailed, true);
            }
        }, 250);
    });

    input.addEventListener('keydown', event => {
        const items = resultsContainer.querySelectorAll('.search-result-item');
        if (resultsContainer.classList.contains('hidden') || items.length === 0) return;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            selectedIndex = (selectedIndex + 1) % items.length;
            updateKeyboardSelection();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateKeyboardSelection();
        } else if (event.key === 'Enter' && selectedIndex >= 0) {
            event.preventDefault();
            items[selectedIndex]?.click();
        } else if (event.key === 'Escape') {
            hideResults();
        }
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('#global-search-container')) {
            hideResults();
        }
    });
});
