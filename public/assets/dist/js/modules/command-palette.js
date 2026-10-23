document.addEventListener('DOMContentLoaded', () => {
    const lang = (document.documentElement.lang || 'tr').toLowerCase().slice(0, 2);
    const t = {
        tr: {
            ariaLabel: 'Komut Paleti',
            placeholder: 'Konu, kategori ara veya bir işleme git... (Ctrl+K)',
            navHint: '↑↓ Gezin',
            openHint: '↵ Aç',
            closeHint: 'ESC Kapat',
            empty: 'Eşleşen komut veya konu bulunamadı.',
            createTopic: 'Yeni Konu Aç',
            browseCategories: 'Kategorilere Göz At',
            notifications: 'Bildirimler',
            directMessages: 'Özel Mesajlar',
            bookmarks: 'Yer İmleri',
            leaderboard: 'Liderlik Tablosu ve Rozetler',
            toggleTheme: 'Koyu / Açık Temayı Değiştir',
            myProfile: 'Profilim'
        },
        de: {
            ariaLabel: 'Befehlspalette',
            placeholder: 'Themen, Kategorien suchen oder Aktion ausführen... (Ctrl+K)',
            navHint: '↑↓ Navigieren',
            openHint: '↵ Öffnen',
            closeHint: 'ESC Schließen',
            empty: 'Keine passenden Befehle oder Themen gefunden.',
            createTopic: 'Neues Thema erstellen',
            browseCategories: 'Kategorien durchsuchen',
            notifications: 'Benachrichtigungen',
            directMessages: 'Direktnachrichten',
            bookmarks: 'Lesezeichen',
            leaderboard: 'Rangliste & Abzeichen',
            toggleTheme: 'Dunkles / Helles Design umschalten',
            myProfile: 'Mein Profil'
        },
        en: {
            ariaLabel: 'Command Palette',
            placeholder: 'Search topics, categories or jump to action... (Ctrl+K)',
            navHint: '↑↓ Navigate',
            openHint: '↵ Open',
            closeHint: 'ESC Close',
            empty: 'No matching commands or topics found.',
            createTopic: 'Create New Topic',
            browseCategories: 'Browse Categories',
            notifications: 'Notifications',
            directMessages: 'Direct Messages',
            bookmarks: 'Bookmarks',
            leaderboard: 'Leaderboard & Badges',
            toggleTheme: 'Toggle Dark / Light Theme',
            myProfile: 'My Profile'
        }
    }[lang] || {
        ariaLabel: 'Komut Paleti',
        placeholder: 'Konu, kategori ara veya bir işleme git... (Ctrl+K)',
        navHint: '↑↓ Gezin',
        openHint: '↵ Aç',
        closeHint: 'ESC Kapat',
        empty: 'Eşleşen komut veya konu bulunamadı.',
        createTopic: 'Yeni Konu Aç',
        browseCategories: 'Kategorilere Göz At',
        notifications: 'Bildirimler',
        directMessages: 'Özel Mesajlar',
        bookmarks: 'Yer İmleri',
        leaderboard: 'Liderlik Tablosu ve Rozetler',
        toggleTheme: 'Koyu / Açık Temayı Değiştir',
        myProfile: 'Profilim'
    };

    let modal = document.getElementById('command-palette-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'command-palette-modal';
        modal.className = 'command-palette-modal hidden';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', t.ariaLabel);

        const backdrop = document.createElement('div');
        backdrop.className = 'command-palette-backdrop';
        backdrop.dataset.paletteClose = '';

        const container = document.createElement('div');
        container.className = 'command-palette-container';

        const header = document.createElement('div');
        header.className = 'command-palette-search-wrap';

        const searchIcon = document.createElement('i');
        searchIcon.className = 'fa-solid fa-magnifying-glass command-palette-search-icon';
        searchIcon.setAttribute('aria-hidden', 'true');

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'command-palette-input';
        input.placeholder = t.placeholder;
        input.dataset.paletteInput = '';
        input.autocomplete = 'off';

        const kbd = document.createElement('kbd');
        kbd.className = 'command-palette-kbd';
        kbd.textContent = 'ESC';

        header.append(searchIcon, input, kbd);

        const list = document.createElement('ul');
        list.className = 'command-palette-results';
        list.dataset.paletteList = '';

        const footer = document.createElement('div');
        footer.className = 'command-palette-footer';

        const footerHints = document.createElement('div');
        footerHints.className = 'command-palette-hints';

        const hint1 = document.createElement('span');
        hint1.textContent = t.navHint;
        const hint2 = document.createElement('span');
        hint2.textContent = t.openHint;
        const hint3 = document.createElement('span');
        hint3.textContent = t.closeHint;

        footerHints.append(hint1, hint2, hint3);
        footer.appendChild(footerHints);

        container.append(header, list, footer);
        modal.append(backdrop, container);
        document.body.appendChild(modal);
    }

    const input = modal.querySelector('[data-palette-input]');
    const list = modal.querySelector('[data-palette-list]');

    const routes = window.__appConfig?.routes || {};
    const defaultActions = [
        { label: t.createTopic, icon: 'fa-plus', url: routes.threadsCreate || '', shortcut: 'C' },
        { label: t.browseCategories, icon: 'fa-layer-group', url: routes.categories || '', shortcut: 'G C' },
        { label: t.notifications, icon: 'fa-bell', url: routes.notifications || '', shortcut: 'G N' },
        { label: t.directMessages, icon: 'fa-envelope', url: routes.messages || '', shortcut: 'G M' },
        { label: t.bookmarks, icon: 'fa-bookmark', url: routes.bookmarks || '', shortcut: 'G B' },
        { label: t.leaderboard, icon: 'fa-trophy', url: routes.leaderboard || '', shortcut: 'G L' },
        { label: t.toggleTheme, icon: 'fa-moon', action: 'toggle-theme', shortcut: 'T' },
        { label: t.myProfile, icon: 'fa-user', url: routes.profile || '', shortcut: 'G P' }
    ];

    function openPalette() {
        modal.classList.remove('hidden');
        document.body.classList.add('command-palette-open');
        if (input) {
            input.value = '';
            renderResults(defaultActions);
            setTimeout(() => input.focus(), 50);
        }
    }

    function closePalette() {
        modal.classList.add('hidden');
        document.body.classList.remove('command-palette-open');
    }

    function renderResults(items) {
        if (!list) return;
        list.replaceChildren();

        if (items.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'command-palette-empty';
            empty.textContent = t.empty;
            list.appendChild(empty);
            return;
        }

        items.forEach((item, index) => {
            const li = document.createElement('li');
            li.className = `command-palette-item${index === 0 ? ' command-palette-item--active' : ''}`;
            li.dataset.paletteIndex = String(index);

            const icon = document.createElement('i');
            icon.className = `fa-solid ${item.icon || 'fa-arrow-right'} command-palette-item-icon`;
            icon.setAttribute('aria-hidden', 'true');

            const label = document.createElement('span');
            label.className = 'command-palette-item-label';
            label.textContent = item.label;

            li.append(icon, label);

            if (item.shortcut) {
                const kbd = document.createElement('kbd');
                kbd.className = 'command-palette-item-kbd';
                kbd.textContent = item.shortcut;
                li.appendChild(kbd);
            }

            li.addEventListener('click', () => {
                executeItem(item);
            });

            list.appendChild(li);
        });
    }

    function executeItem(item) {
        closePalette();
        if (item.url) {
            window.location.href = item.url;
        } else if (item.action === 'toggle-theme') {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark') || html.dataset.themeMode === 'dark';
            const next = isDark ? 'light' : 'dark';
            html.classList.toggle('dark', next === 'dark');
            html.dataset.themeMode = next;
            try {
                localStorage.setItem('theme_mode', next);
            } catch (_) {}
        }
    }

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (modal.classList.contains('hidden')) {
                openPalette();
            } else {
                closePalette();
            }
            return;
        }

        if (modal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            closePalette();
            return;
        }

        const items = Array.from(list.querySelectorAll('.command-palette-item'));
        if (items.length === 0) return;
        const activeIdx = items.findIndex(el => el.classList.contains('command-palette-item--active'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            const nextIdx = (activeIdx + 1) % items.length;
            items.forEach((el, i) => el.classList.toggle('command-palette-item--active', i === nextIdx));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevIdx = (activeIdx - 1 + items.length) % items.length;
            items.forEach((el, i) => el.classList.toggle('command-palette-item--active', i === prevIdx));
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIdx >= 0 && items[activeIdx]) {
                items[activeIdx].click();
            }
        }
    });

    if (input) {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            if (q === '') {
                renderResults(defaultActions);
                return;
            }

            const filtered = defaultActions.filter(a => a.label.toLowerCase().includes(q));
            renderResults(filtered);
        });
    }

    modal.addEventListener('click', (e) => {
        if (e.target.dataset.paletteClose !== undefined || e.target === modal) {
            closePalette();
        }
    });

    window.openCommandPalette = openPalette;
});
