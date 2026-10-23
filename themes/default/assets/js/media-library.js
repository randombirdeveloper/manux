function getMediaConfig() {
    const el = document.querySelector('[data-media-config]');
    return el && el.dataset ? el.dataset : (window.MediaLibraryConfig || {});
}

function getCsrfToken() {
    if (typeof document === 'undefined') {
        return '';
    }
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
}

function buildMutatingHeaders(extra = {}) {
    const headers = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...extra
    };
    const token = getCsrfToken();
    if (token) {
        headers['X-CSRF-Token'] = token;
    }
    return headers;
}

function extractErrorMessage(data, fallback = '') {
    if (!data || typeof data !== 'object') {
        return fallback;
    }
    if (typeof data.error === 'string' && data.error.trim() !== '') {
        return data.error;
    }
    if (data.error && typeof data.error === 'object' && typeof data.error.message === 'string' && data.error.message.trim() !== '') {
        return data.error.message;
    }
    if (typeof data.message === 'string' && data.message.trim() !== '') {
        return data.message;
    }
    return fallback;
}

function showLocalizedError(btn, message) {
    const errorTitle = (btn && btn.dataset && btn.dataset.swalErrorTitle) ? btn.dataset.swalErrorTitle : '';
    const errorText = message || ((btn && btn.dataset && btn.dataset.swalErrorText) ? btn.dataset.swalErrorText : '');
    if (window.Swal && (errorTitle || errorText)) {
        window.Swal.fire({
            icon: 'error',
            title: errorTitle,
            text: errorText
        });
    }
}

function promptGuestLogin(btn) {
    if (!btn || !btn.dataset || btn.dataset.guest !== '1') {
        return false;
    }
    const loginUrl = btn.dataset.loginUrl || '';
    if (!loginUrl) {
        return true;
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
    return true;
}

function incrementProgress(entryId, type, btn) {
    const config = getMediaConfig();
    const baseUrl = config.libraryUrl || '/api/v1/library';
    if (!baseUrl) return;

    return fetch(baseUrl + '/' + entryId, {
        method: 'PUT',
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify({
            episodes: type === 'anime' ? 1 : undefined,
            chapters: type === 'manga' ? 1.0 : undefined
        })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            window.location.reload();
        } else {
            showLocalizedError(btn, extractErrorMessage(data));
        }
    })
    .catch(() => {
        showLocalizedError(btn, '');
    });
}

function openCreateListModal() {
    const modal = document.getElementById('createListModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.removeAttribute('hidden');
        modal.style.display = 'flex';
    }
}

function closeCreateListModal() {
    const modal = document.getElementById('createListModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.setAttribute('hidden', 'hidden');
        modal.style.display = 'none';
    }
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
    const url = config.collectionsUrl || '/api/v1/collections';
    if (!url) return;

    return fetch(url, {
        method: 'POST',
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify({
            title: title,
            description: desc,
            visibility: vis
        })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            window.location.reload();
        } else {
            showLocalizedError(null, extractErrorMessage(data));
        }
    })
    .catch(() => {
        showLocalizedError(null, '');
    });
}

function openSearchModal() {
    const modal = document.querySelector('[data-media-search-modal]');
    if (modal) {
        modal.classList.remove('hidden');
        modal.removeAttribute('hidden');
        modal.style.display = 'flex';
        const input = modal.querySelector('[data-search-input]');
        if (input) {
            input.focus();
        }
    }
}

function closeSearchModal() {
    const modal = document.querySelector('[data-media-search-modal]');
    if (modal) {
        modal.classList.add('hidden');
        modal.setAttribute('hidden', 'hidden');
        modal.style.display = 'none';
    }
}

function deleteCollection(id, btn) {
    const config = getMediaConfig();
    const baseUrl = config.collectionsUrl || '/api/v1/collections';
    const redirectUrl = config.collectionsRedirect || '/lists/mine';
    if (!baseUrl) return;

    const executeDelete = () => {
        fetch(baseUrl + '/' + id, {
            method: 'DELETE',
            headers: buildMutatingHeaders()
        })
        .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
            if (ok && payload && payload.success && redirectUrl) {
                window.location.href = redirectUrl;
            } else {
                showLocalizedError(btn, extractErrorMessage(data));
            }
        })
        .catch(() => {
            showLocalizedError(btn, '');
        });
    };

    if (window.Swal) {
        const swalConfig = document.querySelector('[data-swal-config]')?.dataset || {};
        window.Swal.fire({
            icon: 'warning',
            title: (btn && btn.dataset.swalConfirmTitle) || swalConfig.swalTitle || '',
            text: (btn && btn.dataset.swalConfirmText) || swalConfig.swalText || '',
            showCancelButton: true,
            confirmButtonText: swalConfig.swalConfirm || 'OK',
            cancelButtonText: swalConfig.swalCancel || ''
        }).then((result) => {
            if (result.isConfirmed) executeDelete();
        });
    } else {
        executeDelete();
    }
}

function duplicateCollection(id, btn) {
    if (promptGuestLogin(btn)) {
        return Promise.resolve();
    }
    if (btn && btn.getAttribute('aria-busy') === 'true') {
        return Promise.resolve();
    }

    const config = getMediaConfig();
    const baseUrl = (btn && btn.dataset.collectionsUrl) || config.collectionsUrl || '/api/v1/collections';
    const redirectUrl = config.collectionsRedirect || '/lists/mine';
    if (!baseUrl) {
        return Promise.resolve();
    }

    if (btn) {
        btn.setAttribute('aria-busy', 'true');
    }

    return fetch(baseUrl + '/' + id + '/duplicate', {
        method: 'POST',
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, status: res.status, data })))
    .then(({ ok, status, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            const targetUrl = payload.redirect_url
                || (payload.list && payload.list.slug ? '/collections/' + payload.list.slug : '')
                || (payload.list && payload.list.id ? '/collections/' + payload.list.id : '')
                || redirectUrl;
            if (targetUrl) {
                window.location.href = targetUrl;
            }
            return;
        }
        if (status === 401 && btn && btn.dataset && btn.dataset.loginUrl) {
            btn.dataset.guest = '1';
            promptGuestLogin(btn);
            return;
        }
        const errMsg = extractErrorMessage(data, btn && btn.dataset ? btn.dataset.swalErrorText : '');
        showLocalizedError(btn, errMsg);
    })
    .catch(() => {
        showLocalizedError(btn, btn && btn.dataset ? btn.dataset.swalErrorText : '');
    })
    .finally(() => {
        if (btn) {
            btn.removeAttribute('aria-busy');
        }
    });
}

function removeItem(listId, mediaItemId, btn) {
    const config = getMediaConfig();
    const baseUrl = config.collectionsUrl || '/api/v1/collections';
    if (!baseUrl) return;

    return fetch(baseUrl + '/' + listId + '/items/' + mediaItemId, {
        method: 'DELETE',
        headers: buildMutatingHeaders()
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            window.location.reload();
        } else {
            showLocalizedError(btn, extractErrorMessage(data));
        }
    })
    .catch(() => {
        showLocalizedError(btn, '');
    });
}

function addMediaToCollection(listId, mediaItemId, btn) {
    if (!listId || !mediaItemId) {
        return Promise.resolve();
    }
    if (promptGuestLogin(btn)) {
        return Promise.resolve();
    }
    const config = getMediaConfig();
    const baseUrl = (btn && btn.dataset.collectionsUrl) || config.collectionsUrl || '/api/v1/collections';
    if (btn) {
        btn.setAttribute('aria-busy', 'true');
    }

    return fetch(baseUrl + '/' + encodeURIComponent(listId) + '/items', {
        method: 'POST',
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify({ media_item_id: Number(mediaItemId) })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            if (window.Swal && btn && btn.dataset && btn.dataset.swalSuccessText) {
                window.Swal.fire({
                    icon: 'success',
                    title: btn.dataset.swalSuccessTitle || '',
                    text: btn.dataset.swalSuccessText,
                    timer: 1600,
                    showConfirmButton: false
                });
            } else {
                window.location.reload();
            }
        } else {
            showLocalizedError(btn, extractErrorMessage(data, btn && btn.dataset ? btn.dataset.swalErrorText : ''));
        }
    })
    .catch(() => {
        showLocalizedError(btn, btn && btn.dataset ? btn.dataset.swalErrorText : '');
    })
    .finally(() => {
        if (btn) {
            btn.removeAttribute('aria-busy');
        }
    });
}

function duplicateTierList(id, btn) {
    if (promptGuestLogin(btn)) {
        return Promise.resolve();
    }
    if (btn && btn.getAttribute('aria-busy') === 'true') {
        return Promise.resolve();
    }

    const config = getMediaConfig();
    const baseUrl = (btn && btn.dataset.duplicateTierListUrl) || config.duplicateTierListUrl || '/api/v1/tier-lists';
    if (!baseUrl) {
        return Promise.resolve();
    }

    if (btn) {
        btn.setAttribute('aria-busy', 'true');
    }

    return fetch(baseUrl + '/' + id + '/duplicate', {
        method: 'POST',
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, status: res.status, data })))
    .then(({ ok, status, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            const pattern = config.editUrlPattern || '';
            const targetUrl = payload.redirect_url
                || (pattern && payload.tier_list ? pattern.replace('999999', String(payload.tier_list.id)) : '')
                || (payload.tier_list && payload.tier_list.id ? '/tier-lists/' + payload.tier_list.id + '/edit' : '');
            if (targetUrl) {
                window.location.href = targetUrl;
            }
            return;
        }
        if (status === 401 && btn && btn.dataset && btn.dataset.loginUrl) {
            btn.dataset.guest = '1';
            promptGuestLogin(btn);
            return;
        }
        const errMsg = extractErrorMessage(data, btn && btn.dataset ? btn.dataset.swalErrorText : '');
        showLocalizedError(btn, errMsg);
    })
    .catch(() => {
        showLocalizedError(btn, btn && btn.dataset ? btn.dataset.swalErrorText : '');
    })
    .finally(() => {
        if (btn) {
            btn.removeAttribute('aria-busy');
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
        headers: buildMutatingHeaders({ 'Content-Type': 'application/json' }),
        body: JSON.stringify({
            title: title,
            description: desc,
            category: cat
        })
    })
    .then((res) => res.json().catch(() => ({})).then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        const payload = (data && typeof data === 'object' && data.data) ? data.data : data;
        if (ok && payload && payload.success) {
            if (redirectUrl) window.location.href = redirectUrl;
        } else {
            showLocalizedError(null, extractErrorMessage(data));
        }
    })
    .catch(() => {
        showLocalizedError(null, '');
    });
}

function testConnection(provider) {
    const config = getMediaConfig();
    const endpoint = config.testProviderUrl || '';
    if (!endpoint) return;

    const separator = endpoint.includes('?') ? '&' : '?';
    fetch(endpoint + separator + 'provider=' + encodeURIComponent(provider))
        .then((res) => res.json())
        .then((data) => {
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

    if (promptGuestLogin(btn)) {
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
        headers: buildMutatingHeaders({
            'Content-Type': 'application/json'
        })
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
            const errMsg = extractErrorMessage(data, btn.dataset.swalErrorText);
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
            try {
                const parsedUrl = new URL(url, window.location.origin);
                const nextPath = parsedUrl.pathname + parsedUrl.search;
                if (typeof sessionStorage !== 'undefined') {
                    sessionStorage.setItem('htmx-current-path-for-history', nextPath);
                }
            } catch (_) {}
            window.history.pushState(null, '', url);
        }
        if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
            window.DataSaver.refreshMedia(gridWrap);
        }
        if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
            window.initAvatarFallbacks(gridWrap);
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

            const modalCloseBtn = e.target.closest('[data-modal-close]');
            if (modalCloseBtn) {
                closeSearchModal();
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
                e.preventDefault();
                e.stopPropagation();
                removeItem(Number(removeBtn.dataset.listId), Number(removeBtn.dataset.itemId), removeBtn);
                return;
            }

            const searchBtn = e.target.closest('[data-action="open-search-modal"]');
            if (searchBtn) {
                openSearchModal();
                return;
            }

            const deleteBtn = e.target.closest('[data-action="delete-collection"]');
            if (deleteBtn && deleteBtn.dataset.listId) {
                deleteCollection(Number(deleteBtn.dataset.listId), deleteBtn);
                return;
            }

            const dupBtn = e.target.closest('[data-action="duplicate-collection"]');
            if (dupBtn && dupBtn.dataset.listId) {
                duplicateCollection(Number(dupBtn.dataset.listId), dupBtn);
                return;
            }

            const dupTierBtn = e.target.closest('[data-action="duplicate-tier-list"]');
            if (dupTierBtn && dupTierBtn.dataset.tierlistId) {
                duplicateTierList(Number(dupTierBtn.dataset.tierlistId), dupTierBtn);
                return;
            }

            const addToColBtn = e.target.closest('[data-action="add-item-to-collection"]');
            if (addToColBtn && addToColBtn.dataset.itemId) {
                const selectEl = document.getElementById('detailCollectionSelect');
                const listId = addToColBtn.dataset.listId || (selectEl ? selectEl.value : '');
                if (listId) {
                    addMediaToCollection(Number(listId), Number(addToColBtn.dataset.itemId), addToColBtn);
                }
                return;
            }

            const incBtn = e.target.closest('[data-action="increment-progress"]');
            if (incBtn && incBtn.dataset.entryId && incBtn.dataset.type) {
                incrementProgress(Number(incBtn.dataset.entryId), incBtn.dataset.type, incBtn);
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
                const searchEl = document.getElementById('mediaDiscoverySearchInput');
                if (searchEl) {
                    searchEl.value = '';
                    const clearBtn = searchEl.parentElement ? searchEl.parentElement.querySelector('[data-action="clear-search"]') : null;
                    if (clearBtn) clearBtn.classList.remove('is-visible');
                }
                document.querySelectorAll('.media-discovery-tab').forEach((t) => {
                    t.classList.toggle('is-active', t.dataset.kind === 'all');
                });
                const resetSelects = [
                    ['mediaFilterProfile', 'all'],
                    ['mediaFilterVisibility', 'all'],
                    ['mediaFilterSort', 'updated_desc']
                ];
                resetSelects.forEach(([id, val]) => {
                    const sel = document.getElementById(id);
                    if (sel && sel.value !== val) {
                        sel.value = val;
                        sel.dispatchEvent(new Event('update'));
                    }
                });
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

        window.addEventListener('popstate', (e) => {
            if (e.state && e.state.htmx) {
                return;
            }
            if (document.querySelector('[data-discovery-root]')) {
                try {
                    if (typeof sessionStorage !== 'undefined') {
                        sessionStorage.setItem('htmx-current-path-for-history', window.location.pathname + window.location.search);
                    }
                } catch (_) {}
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

    const saverRegion = container.querySelector('[data-data-saver-region]') || (container instanceof Element && container.hasAttribute('data-data-saver-region') ? container : null);
    if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.refreshMedia === 'function') {
        if (saverRegion) {
            window.DataSaver.refreshMedia(saverRegion);
        }
    }
    if (typeof window !== 'undefined' && typeof window.initAvatarFallbacks === 'function') {
        window.initAvatarFallbacks(saverRegion || container);
    }
}

if (typeof window !== 'undefined') {
    window.initMediaLibrary = initMediaLibrary;
    window.toggleListLike = toggleListLike;
    window.duplicateCollection = duplicateCollection;
    window.duplicateTierList = duplicateTierList;
    window.buildDiscoveryQueryUrl = buildDiscoveryQueryUrl;
    window.fetchDiscoveryResults = fetchDiscoveryResults;
}

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initMediaLibrary,
        toggleListLike,
        duplicateCollection,
        duplicateTierList,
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
