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
        });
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
}

if (typeof window !== 'undefined') {
    window.initMediaLibrary = initMediaLibrary;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initMediaLibrary());
} else {
    initMediaLibrary();
}

document.addEventListener('htmx:afterSwap', (e) => {
    initMediaLibrary(e.target instanceof Element ? e.target : document);
});
