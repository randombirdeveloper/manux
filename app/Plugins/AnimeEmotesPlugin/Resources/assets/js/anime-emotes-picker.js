(function () {
    'use strict';

    let catalogData = null;
    let popoverEl = null;
    let activeTargetInput = null;
    let activeCategory = 'all';
    let activeType = 'all';
    let searchQuery = '';

    function init() {
        document.addEventListener('click', handleGlobalClick);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closePopover();
            }
        });
    }

    function handleGlobalClick(e) {
        const trigger = e.target.closest('[data-anime-emotes-trigger]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            togglePopover(trigger);
            return;
        }

        if (popoverEl && !popoverEl.contains(e.target)) {
            closePopover();
        }
    }

    function togglePopover(trigger) {
        if (!popoverEl || !document.body.contains(popoverEl)) {
            document.querySelectorAll('.anime-picker-popover').forEach(function (el) {
                el.remove();
            });
            createPopover();
        }

        if (popoverEl.classList.contains('is-open')) {
            closePopover();
            return;
        }

        const targetSelector = trigger.getAttribute('data-target-input');
        if (targetSelector) {
            activeTargetInput = document.querySelector(targetSelector);
        } else {
            const form = trigger.closest('form');
            activeTargetInput = form ? form.querySelector('textarea, [contenteditable="true"]') : document.querySelector('textarea, [contenteditable="true"]');
        }

        positionPopover(trigger);
        popoverEl.classList.add('is-open');

        if (!catalogData) {
            fetchCatalog();
        } else {
            renderEmotes();
        }

        const searchInput = popoverEl.querySelector('.anime-picker-search');
        if (searchInput) {
            setTimeout(function () {
                searchInput.focus();
            }, 50);
        }
    }

    function closePopover() {
        if (popoverEl) {
            popoverEl.classList.remove('is-open');
        }
    }

    function positionPopover(trigger) {
        const rect = trigger.getBoundingClientRect();
        const popoverWidth = 360;
        let left = rect.left;
        let top = rect.bottom + window.scrollY + 8;

        if (left + popoverWidth > window.innerWidth - 12) {
            left = window.innerWidth - popoverWidth - 12;
        }
        if (left < 12) {
            left = 12;
        }

        popoverEl.style.left = left + 'px';
        popoverEl.style.top = top + 'px';
    }

    function createPopover() {
        const lang = (document.documentElement.lang || 'tr').toLowerCase();
        const titleText = (window.AnimeEmotesI18n && window.AnimeEmotesI18n.title)
            || (lang.startsWith('en') ? 'Anime Emotes' : (lang.startsWith('de') ? 'Anime-Emotes' : 'Anime Emojileri'));
        popoverEl = document.createElement('div');
        popoverEl.className = 'anime-picker-popover';
        popoverEl.innerHTML = `
            <div class="anime-picker-header">
                <div class="anime-picker-title">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span data-i18n="title">${titleText}</span>
                </div>
                <button type="button" class="btn btn--ghost btn--xs" data-action="close" style="color: rgba(255,255,255,0.6); padding: 4px;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="anime-picker-search-wrap">
                <i class="fa-solid fa-magnifying-glass anime-picker-search-icon"></i>
                <input type="text" class="anime-picker-search" placeholder="Emoji veya GIF ara..." />
            </div>
            <div class="anime-picker-tabs">
                <button type="button" class="anime-picker-tab is-active" data-cat="all">Tümü</button>
                <button type="button" class="anime-picker-tab" data-type="emoji">Mini Emoji</button>
                <button type="button" class="anime-picker-tab" data-type="gif">GIF</button>
                <button type="button" class="anime-picker-tab" data-type="sticker">Çıkartma</button>
            </div>
            <div class="anime-picker-body">
                <div class="anime-picker-empty">Yükleniyor...</div>
            </div>
        `;

        document.body.appendChild(popoverEl);

        popoverEl.querySelector('[data-action="close"]').addEventListener('click', closePopover);

        const searchInput = popoverEl.querySelector('.anime-picker-search');
        searchInput.addEventListener('input', function (e) {
            searchQuery = e.target.value.toLowerCase().trim();
            renderEmotes();
        });

        const tabsContainer = popoverEl.querySelector('.anime-picker-tabs');
        tabsContainer.addEventListener('click', function (e) {
            const tab = e.target.closest('.anime-picker-tab');
            if (!tab) return;

            tabsContainer.querySelectorAll('.anime-picker-tab').forEach(function (t) {
                t.classList.remove('is-active');
            });
            tab.classList.add('is-active');

            if (tab.hasAttribute('data-cat')) {
                activeCategory = tab.getAttribute('data-cat');
                activeType = 'all';
            } else if (tab.hasAttribute('data-type')) {
                activeType = tab.getAttribute('data-type');
                activeCategory = 'all';
            }
            renderEmotes();
        });

        const bodyContainer = popoverEl.querySelector('.anime-picker-body');
        bodyContainer.addEventListener('click', function (e) {
            const item = e.target.closest('.anime-picker-item');
            if (!item) return;

            const code = item.getAttribute('data-code');
            if (code) {
                insertEmoteCode(code);
                closePopover();
            }
        });
    }

    function fetchCatalog() {
        const catalogEndpoint = popoverEl?.dataset?.catalogUrl || window.__appConfig?.api?.emotesCatalog || '';
        if (!catalogEndpoint) return;

        fetch(catalogEndpoint)
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                catalogData = data;
                appendDynamicCategories(data.categories || []);
                renderEmotes();
            })
            .catch(function () {
                const body = popoverEl ? popoverEl.querySelector('.anime-picker-body') : null;
                if (body) {
                    const errorText = popoverEl.dataset.errorText || '';
                    body.innerHTML = '<div class="anime-picker-empty">' + errorText + '</div>';
                }
            });
    }

    function appendDynamicCategories(categories) {
        if (!popoverEl || !categories.length) return;
        const tabsContainer = popoverEl.querySelector('.anime-picker-tabs');
        categories.forEach(function (cat) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'anime-picker-tab';
            btn.setAttribute('data-cat', String(cat.id));
            btn.textContent = cat.name;
            tabsContainer.appendChild(btn);
        });
    }

    function renderEmotes() {
        if (!popoverEl || !catalogData) return;
        const body = popoverEl.querySelector('.anime-picker-body');
        const emotes = catalogData.catalog || [];

        const filtered = emotes.filter(function (em) {
            if (activeCategory !== 'all' && String(em.category_id) !== String(activeCategory)) {
                return false;
            }
            if (activeType !== 'all' && em.type !== activeType) {
                return false;
            }
            if (searchQuery !== '') {
                const name = (em.name || '').toLowerCase();
                const code = (em.code || '').toLowerCase();
                return name.includes(searchQuery) || code.includes(searchQuery);
            }
            return true;
        });

        if (activeType === 'gif') {
            body.classList.add('anime-picker-body--gifs');
        } else {
            body.classList.remove('anime-picker-body--gifs');
        }

        if (filtered.length === 0) {
            body.innerHTML = '<div class="anime-picker-empty">Uygun emoji veya GIF bulunamadı.</div>';
            return;
        }

        body.innerHTML = filtered.map(function (em) {
            const thumb = em.thumbnail_url || em.url;
            return `
                <button type="button" class="anime-picker-item" data-code="${escapeHtml(em.code)}" title="${escapeHtml(em.name)} (${escapeHtml(em.code)})">
                    <img src="${escapeHtml(thumb)}" alt="${escapeHtml(em.name)}" loading="lazy" />
                </button>
            `;
        }).join('');
    }

    function insertEmoteCode(code) {
        if (!activeTargetInput) {
            activeTargetInput = document.querySelector('textarea, [contenteditable="true"]');
        }
        if (!activeTargetInput) return;

        if (activeTargetInput.tagName === 'TEXTAREA' || activeTargetInput.tagName === 'INPUT') {
            const start = activeTargetInput.selectionStart || 0;
            const end = activeTargetInput.selectionEnd || 0;
            const text = activeTargetInput.value;
            const insertion = ' ' + code + ' ';
            activeTargetInput.value = text.substring(0, start) + insertion + text.substring(end);
            activeTargetInput.focus();
            activeTargetInput.selectionStart = activeTargetInput.selectionEnd = start + insertion.length;
            activeTargetInput.dispatchEvent(new Event('input', { bubbles: true }));
            return;
        }

        if (activeTargetInput.isContentEditable) {
            activeTargetInput.focus();
            const sel = window.getSelection();
            if (sel && sel.rangeCount > 0) {
                const range = sel.getRangeAt(0);
                range.deleteContents();
                const node = document.createTextNode(' ' + code + ' ');
                range.insertNode(node);
                range.setStartAfter(node);
                range.setEndAfter(node);
                sel.removeAllRanges();
                sel.addRange(range);
            } else {
                activeTargetInput.appendChild(document.createTextNode(' ' + code + ' '));
            }
            activeTargetInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
