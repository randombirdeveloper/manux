(() => {
    const mode = localStorage.getItem('admin_theme_mode') || localStorage.getItem('theme_mode') || 'dark';
    const accent = localStorage.getItem('admin_theme_accent') || localStorage.getItem('theme_accent') || (mode === 'light' ? 'indigo' : 'crimson');
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';

    root.classList.toggle('light', mode === 'light');
    root.classList.toggle('dark', mode !== 'light');
    root.dataset.theme = mode === 'light' ? 'light' : 'dark';
    root.dataset.themeAccent = safeAccent;
    availableAccents.forEach(value => root.classList.remove(`accent-${value}`));
    root.classList.add(`accent-${safeAccent}`);

    window.applyNavMode = function(navMode) {
        const mybbWrapper = document.getElementById('mybb-nav-wrapper');
        const sidebarNavWrapper = document.getElementById('sidebar-nav-wrapper');
        const sidebarHeaderWrapper = document.getElementById('sidebar-header-wrapper');

        if (navMode === 'header') {
            if (mybbWrapper) mybbWrapper.classList.remove('hidden');
            if (sidebarNavWrapper) {
                sidebarNavWrapper.classList.add('hidden');
                sidebarNavWrapper.classList.remove('contents');
            }
            if (sidebarHeaderWrapper) sidebarHeaderWrapper.classList.add('hidden');
        } else {
            if (mybbWrapper) mybbWrapper.classList.add('hidden');
            if (sidebarNavWrapper) {
                sidebarNavWrapper.classList.remove('hidden');
                sidebarNavWrapper.classList.add('contents');
            }
            if (sidebarHeaderWrapper) sidebarHeaderWrapper.classList.remove('hidden');
        }
    };

    const savedNavMode = localStorage.getItem('admin_nav_mode') || 'sidebar';
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            window.applyNavMode(savedNavMode);
        });
    } else {
        window.applyNavMode(savedNavMode);
    }
})();
