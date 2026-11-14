'use strict';

function initMediaPresets(root) {
    const container = root instanceof Element || root instanceof Document ? root : document;
    const tabAvatars = container.querySelector('#tab-btn-avatars') || document.getElementById('tab-btn-avatars');
    const tabBanners = container.querySelector('#tab-btn-banners') || document.getElementById('tab-btn-banners');
    const paneAvatars = container.querySelector('#pane-avatars') || document.getElementById('pane-avatars');
    const paneBanners = container.querySelector('#pane-banners') || document.getElementById('pane-banners');

    if (tabAvatars && tabBanners && !tabAvatars.__presetsBound) {
        tabAvatars.__presetsBound = true;
        tabAvatars.addEventListener('click', () => {
            tabAvatars.classList.remove('text-dark-muted', 'bg-dark-surface', 'border', 'border-dark-border');
            tabAvatars.classList.add('bg-brand-600', 'text-white');
            tabBanners.classList.remove('bg-brand-600', 'text-white');
            tabBanners.classList.add('text-dark-muted', 'bg-dark-surface', 'border', 'border-dark-border');
            if (paneAvatars) paneAvatars.classList.remove('hidden');
            if (paneBanners) paneBanners.classList.add('hidden');
        });

        tabBanners.addEventListener('click', () => {
            tabBanners.classList.remove('text-dark-muted', 'bg-dark-surface', 'border', 'border-dark-border');
            tabBanners.classList.add('bg-brand-600', 'text-white');
            tabAvatars.classList.remove('bg-brand-600', 'text-white');
            tabAvatars.classList.add('text-dark-muted', 'bg-dark-surface', 'border', 'border-dark-border');
            if (paneBanners) paneBanners.classList.remove('hidden');
            if (paneAvatars) paneAvatars.classList.add('hidden');
        });
    }

    const searchAvatars = container.querySelector('#admin-avatar-search') || document.getElementById('admin-avatar-search');
    if (searchAvatars && !searchAvatars.__presetsBound) {
        searchAvatars.__presetsBound = true;
        searchAvatars.addEventListener('input', () => {
            const query = searchAvatars.value.trim().toLocaleLowerCase();
            document.querySelectorAll('.avatar-row').forEach(row => {
                const name = (row.dataset.name || '').toLocaleLowerCase();
                const slug = (row.dataset.slug || '').toLocaleLowerCase();
                const match = query === '' || name.includes(query) || slug.includes(query);
                row.classList.toggle('hidden', !match);
            });
        });
    }

    const searchBanners = container.querySelector('#admin-banner-search') || document.getElementById('admin-banner-search');
    if (searchBanners && !searchBanners.__presetsBound) {
        searchBanners.__presetsBound = true;
        searchBanners.addEventListener('input', () => {
            const query = searchBanners.value.trim().toLocaleLowerCase();
            document.querySelectorAll('.banner-row').forEach(row => {
                const title = (row.dataset.title || '').toLocaleLowerCase();
                const slug = (row.dataset.slug || '').toLocaleLowerCase();
                const match = query === '' || title.includes(query) || slug.includes(query);
                row.classList.toggle('hidden', !match);
            });
        });
    }

    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.removeAttribute('inert');
        modal.removeAttribute('hidden');
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
    };

    const closeModal = (modal) => {
        if (!modal) return;
        if (modal.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        modal.setAttribute('inert', '');
        modal.setAttribute('aria-hidden', 'true');
        modal.setAttribute('hidden', '');
        modal.classList.add('hidden');
    };

    const btnAddAvatar = container.querySelector('#btn-open-add-avatar') || document.getElementById('btn-open-add-avatar');
    if (btnAddAvatar && !btnAddAvatar.__presetsBound) {
        btnAddAvatar.__presetsBound = true;
        btnAddAvatar.addEventListener('click', () => openModal('modal-add-avatar'));
    }

    const btnAddBanner = container.querySelector('#btn-open-add-banner') || document.getElementById('btn-open-add-banner');
    if (btnAddBanner && !btnAddBanner.__presetsBound) {
        btnAddBanner.__presetsBound = true;
        btnAddBanner.addEventListener('click', () => openModal('modal-add-banner'));
    }

    container.querySelectorAll('.btn-close-modal').forEach(btn => {
        if (btn.__presetsBound) return;
        btn.__presetsBound = true;
        btn.addEventListener('click', () => {
            closeModal(btn.closest('[role="dialog"]'));
        });
    });

    container.querySelectorAll('[role="dialog"]').forEach(modal => {
        if (modal.__presetsBound) return;
        modal.__presetsBound = true;
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });
}

if (typeof window !== 'undefined') {
    window.initMediaPresets = initMediaPresets;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initMediaPresets());
} else {
    initMediaPresets();
}

document.addEventListener('htmx:after:swap', (e) => {
    initMediaPresets(e.target instanceof Element ? e.target : document);
});
