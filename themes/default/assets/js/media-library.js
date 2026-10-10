function getMediaConfig() {
    const el = document.querySelector('[data-media-config]');
    return el && el.dataset ? el.dataset : (window.MediaLibraryConfig || {});
}

function incrementProgress(entryId, type) {
    const config = getMediaConfig();
    const baseUrl = config.libraryUrl || '';
    if (!baseUrl) return;

    fetch(baseUrl + '/' + entryId, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            episodes: type === 'anime' ? 1 : undefined,
            chapters: type === 'manga' ? 1.0 : undefined
        })
    }).then(res => res.json()).then(data => {
        if (data.success) {
            window.location.reload();
        }
    });
}

function openCreateListModal() {
    const modal = document.getElementById('createListModal');
    if (modal) modal.style.display = 'flex';
}

function closeCreateListModal() {
    const modal = document.getElementById('createListModal');
    if (modal) modal.style.display = 'none';
}

function submitCreateList(e) {
    e.preventDefault();
    const titleEl = document.getElementById('newListTitle');
    const descEl = document.getElementById('newListDesc');
    const visEl = document.getElementById('newListVisibility');

    const title = titleEl ? titleEl.value : '';
    const desc = descEl ? descEl.value : '';
    const vis = visEl ? visEl.value : 'public';

    const config = getMediaConfig();
    const url = config.collectionsUrl || '';
    if (!url) return;

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            title: title,
            description: desc,
            visibility: vis
        })
    }).then(res => res.json()).then(data => {
        if (data.success) {
            window.location.reload();
        } else if (window.Swal) {
            window.Swal.fire({
                icon: 'error',
                text: data.error || ''
            });
        }
    });
}

function openSearchModal() {
    const modal = document.querySelector('[data-media-search-modal]');
    if (modal) modal.style.display = 'flex';
}

function deleteCollection(id) {
    const config = getMediaConfig();
    const baseUrl = config.collectionsUrl || '';
    const redirectUrl = config.collectionsRedirect || '';
    if (!baseUrl) return;

    const executeDelete = () => {
        fetch(baseUrl + '/' + id, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.success && redirectUrl) window.location.href = redirectUrl;
            });
    };

    if (window.Swal) {
        const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
        window.Swal.fire({
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: swalConfig.swalConfirm || 'OK',
            cancelButtonText: swalConfig.swalCancel || ''
        }).then(result => {
            if (result.isConfirmed) executeDelete();
        });
    } else {
        executeDelete();
    }
}

function duplicateCollection(id) {
    const config = getMediaConfig();
    const baseUrl = config.collectionsUrl || '';
    const redirectUrl = config.collectionsRedirect || '';
    if (!baseUrl) return;

    fetch(baseUrl + '/' + id + '/duplicate', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.list && redirectUrl) {
                window.location.href = redirectUrl + '/' + data.list.id;
            }
        });
}

function removeItem(listId, mediaItemId) {
    const config = getMediaConfig();
    const baseUrl = config.collectionsUrl || '';
    if (!baseUrl) return;

    fetch(baseUrl + '/' + listId + '/items/' + mediaItemId, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) window.location.reload();
        });
}

function duplicateTierList(id) {
    const config = getMediaConfig();
    const baseUrl = config.duplicateTierListUrl || '';
    if (!baseUrl) return;

    fetch(baseUrl + '/' + id + '/duplicate', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.tier_list) {
                const pattern = config.editUrlPattern || '';
                const url = pattern ? pattern.replace('999999', String(data.tier_list.id)) : '';
                if (url) window.location.href = url;
            }
        });
}

function submitTemplate(e, id) {
    e.preventDefault();
    const titleEl = document.getElementById('tplTitle');
    const descEl = document.getElementById('tplDesc');
    const catEl = document.getElementById('tplCategory');

    const title = titleEl ? titleEl.value : '';
    const desc = descEl ? descEl.value : '';
    const cat = catEl ? catEl.value : 'Anime';

    const config = getMediaConfig();
    const baseUrl = config.templatesUrl || '';
    const redirectUrl = config.templatesRedirect || '';
    if (!baseUrl) return;

    const url = id ? baseUrl + '/' + id : baseUrl;
    const method = id ? 'PUT' : 'POST';

    fetch(url, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            title: title,
            description: desc,
            category: cat
        })
    }).then(res => res.json()).then(data => {
        if (data.success) {
            if (redirectUrl) window.location.href = redirectUrl;
        } else if (window.Swal) {
            window.Swal.fire({
                icon: 'error',
                text: data.error || ''
            });
        }
    });
}

function testConnection(provider) {
    const config = getMediaConfig();
    const endpoint = config.testProviderUrl || '';
    if (!endpoint) return;

    const separator = endpoint.includes('?') ? '&' : '?';
    fetch(endpoint + separator + 'provider=' + encodeURIComponent(provider))
        .then(res => res.json())
        .then(data => {
            if (window.Swal) {
                window.Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    text: data.message || ''
                });
            }
        });
}

let mediaLibraryBound = false;
let discoveryAbortController = null;
let discoverySearchTimer = null;

function rollbackLikeState(btn, wasLiked, prevCount, errorMessage) {
    btn.dataset.isLiked = wasLiked ? '1' : '0';
    btn.dataset.likeCount = String(prevCount);
    btn.classList.toggle('is-liked', wasLiked);
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = wasLiked ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    }
    const countEl = btn.querySelector('.media-like-count');
    if (countEl) {
        countEl.textContent = String(prevCount);
    }
    if (window.Swal && errorMessage) {
        window.Swal.fire({
            icon: 'error',
            title: btn.dataset.swalErrorTitle || '',
            text: errorMessage
        });
    }
}

function toggleListLike(btn) {
    if (!btn || btn.getAttribute('aria-busy') === 'true') {
        return;
    }

    if (btn.dataset.guest === '1') {
        const loginUrl = btn.dataset.loginUrl || '';
        if (!loginUrl) {
            return;
        }
        if (window.Swal) {
            window.Swal.fire({
                icon: 'info',
                title: btn.dataset.swalLoginTitle || '',
                text: btn.dataset.swalLoginText || '',
                showCancelButton: true
            }).then((res) => {
                if (res.isConfirmed) {
                    window.location.href = loginUrl;
                }
            });
        } else {
            window.location.href = loginUrl;
        }
        return;
    }

    const kind = btn.dataset.kind;
    const id = btn.dataset.id;
    if (!kind || !id) {
        return;
    }

    btn.setAttribute('aria-busy', 'true');

    const wasLiked = btn.dataset.isLiked === '1';
    const prevCount = parseInt(btn.dataset.likeCount || '0', 10);
    const newLiked = !wasLiked;
    const newCount = newLiked ? (prevCount + 1) : Math.max(0, prevCount - 1);

    btn.dataset.isLiked = newLiked ? '1' : '0';
    btn.dataset.likeCount = String(newCount);
    btn.classList.toggle('is-liked', newLiked);
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = newLiked ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    }
    const countEl = btn.querySelector('.media-like-count');
    if (countEl) {
        countEl.textContent = String(newCount);
    }

    const method = newLiked ? 'PUT' : 'DELETE';
    const apiUrl = '/api/v1/lists/' + encodeURIComponent(kind) + '/' + encodeURIComponent(id) + '/like';

    return fetch(apiUrl, {
        method: method,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            const confirmedCount = typeof payload.like_count === 'number' ? payload.like_count : newCount;
            const confirmedLiked = typeof payload.liked === 'boolean' ? payload.liked : newLiked;
            btn.dataset.likeCount = String(confirmedCount);
            btn.dataset.isLiked = confirmedLiked ? '1' : '0';
            btn.classList.toggle('is-liked', confirmedLiked);
            if (icon) {
                icon.className = confirmedLiked ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
            }
            if (countEl) {
                countEl.textContent = String(confirmedCount);
            }
        } else {
            const errMsg = data && data.error ? data.error : btn.dataset.swalErrorText;
            rollbackLikeState(btn, wasLiked, prevCount, errMsg);
        }
    })
    .catch(() => {
        rollbackLikeState(btn, wasLiked, prevCount, btn.dataset.swalErrorText);
    })
    .finally(() => {
        btn.removeAttribute('aria-busy');
    });
}

function buildDiscoveryQueryUrl(overrides = {}) {
    const root = document.querySelector('[data-discovery-root]');
    const baseUrl = root && root.dataset.indexUrl ? root.dataset.indexUrl : window.location.pathname;
    const currentUrl = new URL(window.location.href, window.location.origin);
    const params = new URLSearchParams(currentUrl.search);

    const searchInput = document.getElementById('mediaDiscoverySearchInput');
    const profileSelect = document.getElementById('mediaFilterProfile');
    const visibilitySelect = document.getElementById('mediaFilterVisibility');
    const sortSelect = document.getElementById('mediaFilterSort');
    const activeTab = document.querySelector('.media-discovery-tab.is-active');

    const kind = overrides.kind !== undefined ? overrides.kind : (activeTab ? activeTab.dataset.kind : (params.get('kind') || 'all'));
    const q = overrides.q !== undefined ? overrides.q : (searchInput ? searchInput.value.trim() : (params.get('q') || ''));
    const media = overrides.media !== undefined ? overrides.media : (profileSelect ? profileSelect.value : (params.get('media') || 'all'));
    const visibility = overrides.visibility !== undefined ? overrides.visibility : (visibilitySelect ? visibilitySelect.value : (params.get('visibility') || 'all'));
    const sort = overrides.sort !== undefined ? overrides.sort : (sortSelect ? sortSelect.value : (params.get('sort') || 'updated_desc'));
    const page = overrides.page !== undefined ? overrides.page : (overrides.resetPage ? 1 : (parseInt(params.get('page') || '1', 10)));

    const newParams = new URLSearchParams();
    if (q) newParams.set('q', q);
    if (kind && kind !== 'all') newParams.set('kind', kind);
    if (media && media !== 'all') newParams.set('media', media);
    if (visibility && visibility !== 'all') newParams.set('visibility', visibility);
    if (sort && sort !== 'updated_desc') newParams.set('sort', sort);
    if (page > 1) newParams.set('page', String(page));

    const queryStr = newParams.toString();
    return queryStr ? (baseUrl + '?' + queryStr) : baseUrl;
}

function fetchDiscoveryResults(url, pushState = true) {
    const root = document.querySelector('[data-discovery-root]');
    if (!root) return;

    const gridWrap = document.getElementById('mediaDiscoveryGridWrap');
    const skeleton = document.getElementById('mediaDiscoverySkeleton');
    if (!gridWrap) return;

    if (discoveryAbortController) {
        discoveryAbortController.abort();
    }
    discoveryAbortController = new AbortController();

    if (skeleton) skeleton.classList.remove('hidden');
    gridWrap.style.opacity = '0.35';

    return fetch(url, {
        headers: {
            'HX-Request': 'true',
            'X-Requested-With': 'XMLHttpRequest'
        },
        signal: discoveryAbortController.signal
    })
    .then((res) => res.text())
    .then((html) => {
        gridWrap.innerHTML = html;
        gridWrap.style.opacity = '1';
        if (skeleton) skeleton.classList.add('hidden');
        if (pushState) {
            window.history.pushState(null, '', url);
        }
        if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
            window.DataSaver.refreshMedia(gridWrap);
        }
    })
    .catch((err) => {
        if (err.name !== 'AbortError') {
            gridWrap.style.opacity = '1';
            if (skeleton) skeleton.classList.add('hidden');
        }
    });
}

function handleDiscoverySearchInput(e) {
    const input = e.target;
    const clearBtn = input.parentElement ? input.parentElement.querySelector('[data-action="clear-search"]') : null;
    if (clearBtn) {
        clearBtn.classList.toggle('is-visible', Boolean(input.value.trim()));
    }

    if (discoverySearchTimer) {
        clearTimeout(discoverySearchTimer);
    }

    discoverySearchTimer = setTimeout(() => {
        const nextUrl = buildDiscoveryQueryUrl({ q: input.value.trim(), resetPage: true });
        fetchDiscoveryResults(nextUrl, true);
    }, 300);
}

function initMediaLibrary(root) {
    const container = root instanceof Element || root instanceof Document ? root : document;

    if (!mediaLibraryBound) {
        mediaLibraryBound = true;
        document.addEventListener('click', (e) => {
            const closeBtn = e.target.closest('[data-action="close-modal"]');
            if (closeBtn) {
                closeCreateListModal();
                return;
            }

            const openBtn = e.target.closest('[data-action="open-create-modal"]');
            if (openBtn) {
                openCreateListModal();
                return;
            }

            const testBtn = e.target.closest('[data-action="test-connection"]');
            if (testBtn && testBtn.dataset.provider) {
                testConnection(testBtn.dataset.provider);
                return;
            }

            const removeBtn = e.target.closest('[data-action="remove-collection-item"]');
            if (removeBtn && removeBtn.dataset.listId && removeBtn.dataset.itemId) {
                removeItem(Number(removeBtn.dataset.listId), Number(removeBtn.dataset.itemId));
                return;
            }

            const searchBtn = e.target.closest('[data-action="open-search-modal"]');
            if (searchBtn) {
                openSearchModal();
                return;
            }

            const deleteBtn = e.target.closest('[data-action="delete-collection"]');
            if (deleteBtn && deleteBtn.dataset.listId) {
                deleteCollection(Number(deleteBtn.dataset.listId));
                return;
            }

            const dupBtn = e.target.closest('[data-action="duplicate-collection"]');
            if (dupBtn && dupBtn.dataset.listId) {
                duplicateCollection(Number(dupBtn.dataset.listId));
                return;
            }

            const dupTierBtn = e.target.closest('[data-action="duplicate-tier-list"]');
            if (dupTierBtn && dupTierBtn.dataset.tierlistId) {
                duplicateTierList(Number(dupTierBtn.dataset.tierlistId));
                return;
            }

            const incBtn = e.target.closest('[data-action="increment-progress"]');
            if (incBtn && incBtn.dataset.entryId && incBtn.dataset.type) {
                incrementProgress(Number(incBtn.dataset.entryId), incBtn.dataset.type);
                return;
            }

            const likeBtn = e.target.closest('[data-action="toggle-list-like"]');
            if (likeBtn) {
                toggleListLike(likeBtn);
                return;
            }

            const kindTab = e.target.closest('[data-action="filter-kind"]');
            if (kindTab) {
                e.preventDefault();
                document.querySelectorAll('.media-discovery-tab').forEach((t) => t.classList.remove('is-active'));
                kindTab.classList.add('is-active');
                const nextUrl = buildDiscoveryQueryUrl({ kind: kindTab.dataset.kind, resetPage: true });
                fetchDiscoveryResults(nextUrl, true);
                return;
            }

            const clearSearchBtn = e.target.closest('[data-action="clear-search"]');
            if (clearSearchBtn) {
                const searchInput = document.getElementById('mediaDiscoverySearchInput');
                if (searchInput) {
                    searchInput.value = '';
                }
                clearSearchBtn.classList.remove('is-visible');
                const nextUrl = buildDiscoveryQueryUrl({ q: '', resetPage: true });
                fetchDiscoveryResults(nextUrl, true);
                return;
            }

            const resetFiltersBtn = e.target.closest('[data-action="reset-filters"]');
            if (resetFiltersBtn) {
                e.preventDefault();
                const rootEl = document.querySelector('[data-discovery-root]');
                const resetUrl = rootEl && rootEl.dataset.indexUrl ? rootEl.dataset.indexUrl : window.location.pathname;
                fetchDiscoveryResults(resetUrl, true);
                return;
            }
        });

        document.addEventListener('change', (e) => {
            const filterSelect = e.target.closest('[data-action="filter-change"]');
            if (filterSelect && filterSelect.dataset.param) {
                const nextUrl = buildDiscoveryQueryUrl({
                    [filterSelect.dataset.param]: filterSelect.value,
                    resetPage: true
                });
                fetchDiscoveryResults(nextUrl, true);
            }
        });

        window.addEventListener('popstate', () => {
            if (document.querySelector('[data-discovery-root]')) {
                fetchDiscoveryResults(window.location.href, false);
            }
        });
    }

    const searchInput = container.querySelector('[data-action="search-lists"]');
    if (searchInput && !searchInput.__searchBound) {
        searchInput.__searchBound = true;
        searchInput.addEventListener('input', handleDiscoverySearchInput);
    }

    const createListForm = container.querySelector('form[data-action="create-list"]');
    if (createListForm && !createListForm.__formBound) {
        createListForm.__formBound = true;
        createListForm.addEventListener('submit', submitCreateList);
    }

    const templateForm = container.querySelector('form[data-action="submit-template"]');
    if (templateForm && !templateForm.__formBound) {
        templateForm.__formBound = true;
        templateForm.addEventListener('submit', (e) => {
            const tplId = templateForm.dataset.templateId ? Number(templateForm.dataset.templateId) : null;
            submitTemplate(e, tplId);
        });
    }

    container.querySelectorAll('[data-tier-color]').forEach((el) => {
        el.style.backgroundColor = el.dataset.tierColor;
    });

    if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
        const saverRegion = container.querySelector('[data-data-saver-region]');
        if (saverRegion) {
            window.DataSaver.refreshMedia(saverRegion);
        }
    }
}

if (typeof window !== 'undefined') {
    window.initMediaLibrary = initMediaLibrary;
    window.toggleListLike = toggleListLike;
    window.buildDiscoveryQueryUrl = buildDiscoveryQueryUrl;
    window.fetchDiscoveryResults = fetchDiscoveryResults;
}

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initMediaLibrary,
        toggleListLike,
        buildDiscoveryQueryUrl,
        fetchDiscoveryResults,
        rollbackLikeState
    };
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initMediaLibrary());
} else {
    initMediaLibrary();
}

document.addEventListener('app:pageReady', (e) => {
    initMediaLibrary(e.detail?.rootElement instanceof Element ? e.detail.rootElement : document);
});

document.addEventListener('htmx:afterSwap', (e) => {
    initMediaLibrary(e.target instanceof Element ? e.target : document);
});

