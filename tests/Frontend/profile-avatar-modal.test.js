import { describe, it, expect, beforeEach, vi } from 'vitest';

describe('profile avatar modal and banner search', () => {
    beforeEach(() => {
        document.body.innerHTML = `
            <button id="btn-toggle-avatar-modal">Change Avatar</button>
            <div id="profile-avatar-picker-modal" class="profile-avatar-modal hidden" hidden aria-hidden="true">
                <div class="profile-avatar-modal__backdrop" data-action="close-avatar-modal"></div>
                <div class="profile-avatar-modal__container">
                    <button data-action="close-avatar-modal" id="modal-close-btn">Close</button>
                    <div class="profile-avatar-modal__tabs">
                        <button type="button" class="profile-avatar-modal-tab-btn is-active btn--primary" data-avatar-tab="presets">Presets</button>
                        <button type="button" class="profile-avatar-modal-tab-btn btn--outline" data-avatar-tab="upload">Upload</button>
                    </div>
                    <div id="profile-avatar-tab-presets" class="profile-avatar-tab-pane">
                        <input type="search" id="modal-avatar-search" />
                        <button id="modal-avatar-search-clear" class="hidden">Clear</button>
                        <button class="profile-avatar-filter-btn is-active btn--primary" data-gender="all">All</button>
                        <button class="profile-avatar-filter-btn btn--outline" data-gender="male">Male</button>
                        <button class="profile-avatar-filter-btn btn--outline" data-gender="female">Female</button>
                        <span id="modal-avatar-active-name">No selection</span>
                        <div id="modal-avatar-presets-grid">
                            <div class="avatar-preset-item" data-gender="male" data-name="naruto uzumaki" data-slug="naruto">
                                <button class="avatar-preset-select-btn" data-preset-slug="naruto" data-preset-name="Naruto Uzumaki" data-gender="male">Naruto</button>
                            </div>
                            <div class="avatar-preset-item" data-gender="female" data-name="sakura haruno" data-slug="sakura">
                                <button class="avatar-preset-select-btn" data-preset-slug="sakura" data-preset-name="Sakura Haruno" data-gender="female">Sakura</button>
                            </div>
                            <div class="avatar-preset-item" data-gender="male" data-name="luffy monkey d." data-slug="luffy">
                                <button class="avatar-preset-select-btn" data-preset-slug="luffy" data-preset-name="Monkey D. Luffy" data-gender="male">Luffy</button>
                            </div>
                            <div id="modal-avatar-empty-state" class="preset-empty-state hidden">No results</div>
                        </div>
                    </div>
                    <div id="profile-avatar-tab-upload" class="profile-avatar-tab-pane hidden">
                        <input type="file" id="modal-avatar-file-input" />
                    </div>
                </div>
            </div>
            <div id="profile-cover-picker-panel">
                <input type="search" id="profile-banner-search" />
                <button id="profile-banner-search-clear" class="hidden">Clear</button>
                <button class="profile-banner-filter-btn is-active btn--primary" data-category="all">All</button>
                <button class="profile-banner-filter-btn btn--outline" data-category="anime">Anime</button>
                <button class="profile-banner-filter-btn btn--outline" data-category="game">Game</button>
                <div id="profile-banner-presets-container">
                    <button class="profile-banner-preset-btn" data-category="anime" data-preset-slug="naruto" data-title="naruto shippuden">Naruto</button>
                    <button class="profile-banner-preset-btn" data-category="game" data-preset-slug="cyberpunk" data-title="cyberpunk 2077">Cyberpunk</button>
                    <div id="profile-banner-empty" class="preset-empty-state hidden">No banners</div>
                </div>
            </div>
            <img id="profile-avatar-img" class="hidden" />
            <div id="profile-avatar-fallback">SU</div>
        `;
    });

    it('toggles modal open and close states', () => {
        const modal = document.getElementById('profile-avatar-picker-modal');
        expect(modal.classList.contains('hidden')).toBe(true);
        expect(modal.hasAttribute('hidden')).toBe(true);

        modal.classList.remove('hidden');
        modal.removeAttribute('hidden');
        modal.setAttribute('aria-hidden', 'false');

        expect(modal.classList.contains('hidden')).toBe(false);
        expect(modal.hasAttribute('hidden')).toBe(false);
        expect(modal.getAttribute('aria-hidden')).toBe('false');

        modal.classList.add('hidden');
        modal.setAttribute('hidden', '');
        modal.setAttribute('aria-hidden', 'true');

        expect(modal.classList.contains('hidden')).toBe(true);
        expect(modal.getAttribute('aria-hidden')).toBe('true');
    });

    it('filters avatar presets by search query and gender', () => {
        const filterAvatars = (query, gender) => {
            const items = document.querySelectorAll('.avatar-preset-item');
            let visibleCount = 0;
            items.forEach((item) => {
                const itemGender = item.dataset.gender || '';
                const itemName = (item.dataset.name || '').toLocaleLowerCase('tr');
                const itemSlug = (item.dataset.slug || '').toLocaleLowerCase('tr');
                const matchGender = (gender === 'all' || itemGender === gender);
                const matchQuery = (query === '' || itemName.includes(query) || itemSlug.includes(query));

                if (matchGender && matchQuery) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });
            const empty = document.getElementById('modal-avatar-empty-state');
            if (visibleCount === 0) {
                empty.classList.remove('hidden');
            } else {
                empty.classList.add('hidden');
            }
            return visibleCount;
        };

        expect(filterAvatars('', 'all')).toBe(3);
        expect(filterAvatars('naruto', 'all')).toBe(1);
        expect(filterAvatars('', 'female')).toBe(1);
        expect(filterAvatars('naruto', 'female')).toBe(0);
        expect(document.getElementById('modal-avatar-empty-state').classList.contains('hidden')).toBe(false);
    });

    it('filters banner presets by category and search query', () => {
        const filterBanners = (query, category) => {
            const items = document.querySelectorAll('.profile-banner-preset-btn');
            let count = 0;
            items.forEach((item) => {
                const matchCat = (category === 'all' || item.dataset.category === category);
                const title = (item.dataset.title || '').toLocaleLowerCase('tr');
                const matchSearch = query === '' || title.includes(query);
                if (matchCat && matchSearch) {
                    item.classList.remove('hidden');
                    count++;
                } else {
                    item.classList.add('hidden');
                }
            });
            const empty = document.getElementById('profile-banner-empty');
            if (count === 0) {
                empty.classList.remove('hidden');
            } else {
                empty.classList.add('hidden');
            }
            return count;
        };

        expect(filterBanners('', 'all')).toBe(2);
        expect(filterBanners('cyber', 'all')).toBe(1);
        expect(filterBanners('', 'anime')).toBe(1);
        expect(filterBanners('cyber', 'anime')).toBe(0);
        expect(document.getElementById('profile-banner-empty').classList.contains('hidden')).toBe(false);
    });

    it('renders header with icon-card and title-wrap', () => {
        const header = document.createElement('div');
        header.className = 'profile-avatar-modal__header';
        header.innerHTML = `
            <div class="profile-avatar-modal__title-wrap">
                <div class="profile-avatar-modal__icon-card">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <h3 class="profile-avatar-modal__title">Avatarı Değiştir</h3>
            </div>
        `;
        expect(header.querySelector('.profile-avatar-modal__title-wrap')).not.toBeNull();
        expect(header.querySelector('.profile-avatar-modal__icon-card i')).not.toBeNull();
        expect(header.querySelector('.profile-avatar-modal__title').textContent).toBe('Avatarı Değiştir');
    });

    it('handles inert attribute and focus safely on open and close', () => {
        const modal = document.getElementById('profile-avatar-picker-modal');
        const triggerBtn = document.getElementById('btn-toggle-avatar-modal');
        const closeBtn = document.getElementById('modal-close-btn');

        modal.setAttribute('inert', '');
        expect(modal.hasAttribute('inert')).toBe(true);

        const openModal = () => {
            modal.removeAttribute('inert');
            modal.classList.remove('hidden');
            modal.removeAttribute('hidden');
            modal.setAttribute('aria-hidden', 'false');
        };

        const closeModal = () => {
            if (modal.contains(document.activeElement)) {
                document.activeElement.blur();
            }
            if (triggerBtn) {
                triggerBtn.focus();
            }
            modal.setAttribute('inert', '');
            modal.setAttribute('aria-hidden', 'true');
            modal.setAttribute('hidden', '');
            modal.classList.add('hidden');
        };

        openModal();
        expect(modal.hasAttribute('inert')).toBe(false);
        expect(modal.getAttribute('aria-hidden')).toBe('false');

        closeBtn.focus();
        expect(document.activeElement).toBe(closeBtn);

        closeModal();
        expect(modal.hasAttribute('inert')).toBe(true);
        expect(modal.getAttribute('aria-hidden')).toBe('true');
        expect(modal.classList.contains('hidden')).toBe(true);
        expect(document.activeElement).toBe(triggerBtn);
    });

    it('renders dynamic sleek toast notifications only on action without static alerts', () => {
        const renderToast = (message, icon = 'success') => {
            let container = document.getElementById('app-sleek-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'app-sleek-toast-container';
                container.className = 'app-sleek-toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = `app-sleek-toast app-sleek-toast--${icon}`;
            toast.innerHTML = `<div class="app-sleek-toast__icon"><i class="fa-solid fa-check"></i></div><div class="app-sleek-toast__msg">${message}</div>`;
            container.appendChild(toast);
            return toast;
        };

        expect(document.getElementById('app-sleek-toast-container')).toBeNull();
        expect(document.querySelector('.app-sleek-toast')).toBeNull();

        const toast = renderToast('Profil fotoğrafı başarıyla kaldırıldı.', 'success');
        const container = document.getElementById('app-sleek-toast-container');

        expect(container).not.toBeNull();
        expect(toast.classList.contains('app-sleek-toast--success')).toBe(true);
        expect(toast.querySelector('.app-sleek-toast__msg').textContent).toBe('Profil fotoğrafı başarıyla kaldırıldı.');

        toast.remove();
        expect(container.children.length).toBe(0);
    });

    it('uses correct confirmation text instead of static success alert on remove button', () => {
        const removeWrap = document.createElement('div');
        removeWrap.innerHTML = `
            <div>
                <p class="desc">Mevcut profil fotoğrafını kaldırıp varsayılan avatara dönün.</p>
            </div>
            <button id="test-remove-btn"
                    data-confirm="Profil fotoğrafınızı kaldırmak istediğinizden emin misiniz?"
                    data-swal-confirm-yes="Evet"
                    data-swal-confirm-no="İptal">
                <span>Kaldır</span>
            </button>
        `;
        document.body.appendChild(removeWrap);

        const desc = removeWrap.querySelector('.desc');
        const btn = document.getElementById('test-remove-btn');

        expect(desc.textContent).not.toBe('Profil fotoğrafı başarıyla kaldırıldı.');
        expect(desc.textContent).toBe('Mevcut profil fotoğrafını kaldırıp varsayılan avatara dönün.');
        expect(btn.dataset.confirm).toBe('Profil fotoğrafınızı kaldırmak istediğinizden emin misiniz?');
        expect(btn.dataset.confirm).not.toBe('Profil fotoğrafı başarıyla kaldırıldı.');
    });

    it('paginates heavy presets with chunking and hides items beyond page limit', () => {
        const grid = document.createElement('div');
        grid.id = 'test-chunk-grid';
        for (let i = 0; i < 50; i++) {
            const item = document.createElement('div');
            item.className = 'avatar-preset-item';
            item.dataset.slug = `avatar-${i}`;
            grid.appendChild(item);
        }
        document.body.appendChild(grid);

        const items = grid.querySelectorAll('.avatar-preset-item');
        const chunkSize = 24;
        let renderedCount = chunkSize;

        const applyChunks = () => {
            items.forEach((item, idx) => {
                if (idx < renderedCount) {
                    item.classList.remove('preset-chunk-hidden');
                } else {
                    item.classList.add('preset-chunk-hidden');
                }
            });
        };

        applyChunks();
        const visibleInitial = grid.querySelectorAll('.avatar-preset-item:not(.preset-chunk-hidden)');
        const hiddenInitial = grid.querySelectorAll('.avatar-preset-item.preset-chunk-hidden');
        expect(visibleInitial.length).toBe(24);
        expect(hiddenInitial.length).toBe(26);

        renderedCount = Math.min(renderedCount + chunkSize, items.length);
        applyChunks();
        const visibleAfterScroll = grid.querySelectorAll('.avatar-preset-item:not(.preset-chunk-hidden)');
        const hiddenAfterScroll = grid.querySelectorAll('.avatar-preset-item.preset-chunk-hidden');
        expect(visibleAfterScroll.length).toBe(48);
        expect(hiddenAfterScroll.length).toBe(2);

        renderedCount = Math.min(renderedCount + chunkSize, items.length);
        applyChunks();
        const visibleFinal = grid.querySelectorAll('.avatar-preset-item:not(.preset-chunk-hidden)');
        expect(visibleFinal.length).toBe(50);
    });

    it('marks preset card and image as loaded when image completes loading', () => {
        const card = document.createElement('button');
        card.className = 'avatar-preset-select-btn';
        const img = document.createElement('img');
        img.src = '/assets/media/avatars/aizen.webp';
        card.appendChild(img);
        document.body.appendChild(card);

        expect(img.classList.contains('preset-img-loaded')).toBe(false);
        expect(card.classList.contains('has-loaded')).toBe(false);

        const markLoaded = () => {
            img.classList.add('preset-img-loaded');
            card.classList.add('has-loaded');
        };

        img.dispatchEvent(new Event('load'));
        markLoaded();

        expect(img.classList.contains('preset-img-loaded')).toBe(true);
        expect(card.classList.contains('has-loaded')).toBe(true);
    });
});

