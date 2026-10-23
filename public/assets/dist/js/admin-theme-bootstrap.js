(() => {
    const root = document.documentElement;
    const availableAccents = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    const availableModes = ['midnight', 'dark', 'light', 'ocean'];
    const availableFonts = ['modern', 'jakarta', 'editorial'];

    function getCookie(name) {
        try {
            if (typeof document === 'undefined' || !document.cookie) return null;
            const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name.replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&') + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : null;
        } catch { return null; }
    }

    const defaultMode = root.dataset.defaultMode || 'dark';
    const defaultAccent = root.dataset.defaultAccent || 'crimson';
    const defaultFont = root.dataset.defaultFont || 'modern';

    const mode = localStorage.getItem('theme_mode') || getCookie('theme_mode') || localStorage.getItem('admin_theme_mode') || getCookie('admin_theme_mode') || defaultMode;
    const accent = localStorage.getItem('theme_accent') || getCookie('theme_accent') || localStorage.getItem('admin_theme_accent') || getCookie('admin_theme_accent') || defaultAccent;
    const fontPreset = localStorage.getItem('theme_font_preset') || getCookie('theme_font_preset') || localStorage.getItem('admin_font_preset') || getCookie('admin_font_preset') || defaultFont;

    const safeMode = availableModes.includes(mode) ? mode : 'dark';
    const safeAccent = availableAccents.includes(accent) ? accent : 'crimson';
    const safeFont = availableFonts.includes(fontPreset) ? fontPreset : 'modern';

    availableModes.forEach(m => root.classList.remove(m));
    if (safeMode === 'light') {
        root.classList.remove('dark');
        root.classList.add('light');
    } else {
        root.classList.remove('light');
        root.classList.add('dark');
        if (safeMode !== 'dark') {
            root.classList.add(safeMode);
        }
    }
    root.dataset.theme = safeMode;

    availableAccents.forEach(val => root.classList.remove(`accent-${val}`));
    root.classList.add(`accent-${safeAccent}`);
    root.dataset.themeAccent = safeAccent;
    root.dataset.accent = safeAccent;

    root.dataset.fontPreset = safeFont;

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
