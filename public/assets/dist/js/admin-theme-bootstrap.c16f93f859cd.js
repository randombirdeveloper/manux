(() => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];

    const defaultMode = root.dataset.defaultMode || 'dark';
    const defaultAccent = root.dataset.defaultAccent || 'crimson';

    const mode = localStorage.getItem('admin_theme_mode') || defaultMode;
    const accent = localStorage.getItem('admin_theme_accent') || defaultAccent;
    const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';

    root.classList.toggle('light', mode === 'light');
    root.classList.toggle('dark', mode !== 'light');
    root.dataset.theme = mode === 'light' ? 'light' : 'dark';

    availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
    root.classList.add(`accent-${safeAccent}`);
    root.dataset.themeAccent = safeAccent;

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

    const savedNavMode = localStorage.getItem('admin_nav_mode') || root.dataset.defaultNav || 'sidebar';
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            window.applyNavMode(savedNavMode);
        });
    } else {
        window.applyNavMode(savedNavMode);
    }
})();
