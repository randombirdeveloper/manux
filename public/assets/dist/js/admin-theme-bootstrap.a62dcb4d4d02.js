(() => {
    const mode = localStorage.getItem('theme_mode') || 'dark';
    const accent = localStorage.getItem('theme_accent') || (mode === 'light' ? 'indigo' : 'crimson');
    const root = document.documentElement;
    const palettes = {
        crimson: {
            dark: ['#eb1536', '#d0102d', 'rgba(235, 21, 54, 0.15)', 'rgba(235, 21, 54, 0.4)', 'rgba(235, 21, 54, 0.3)', 'rgba(235, 21, 54, 0.2)'],
            light: ['#dc2626', '#b91c1c', 'rgba(220, 38, 38, 0.12)', 'rgba(220, 38, 38, 0.35)', 'rgba(220, 38, 38, 0.25)', 'rgba(220, 38, 38, 0.2)']
        },
        emerald: {
            dark: ['#10b981', '#059669', 'rgba(16, 185, 129, 0.15)', 'rgba(16, 185, 129, 0.4)', 'rgba(16, 185, 129, 0.3)', 'rgba(16, 185, 129, 0.2)'],
            light: ['#059669', '#047857', 'rgba(5, 150, 105, 0.12)', 'rgba(5, 150, 105, 0.35)', 'rgba(5, 150, 105, 0.25)', 'rgba(5, 150, 105, 0.2)']
        },
        indigo: {
            dark: ['#6366f1', '#4f46e5', 'rgba(99, 102, 241, 0.15)', 'rgba(99, 102, 241, 0.4)', 'rgba(99, 102, 241, 0.3)', 'rgba(99, 102, 241, 0.2)'],
            light: ['#2563eb', '#1d4ed8', 'rgba(37, 99, 235, 0.1)', 'rgba(37, 99, 235, 0.25)', 'rgba(37, 99, 235, 0.25)', 'rgba(37, 99, 235, 0.2)']
        },
        amber: {
            dark: ['#f59e0b', '#d97706', 'rgba(245, 158, 11, 0.15)', 'rgba(245, 158, 11, 0.4)', 'rgba(245, 158, 11, 0.3)', 'rgba(245, 158, 11, 0.2)'],
            light: ['#d97706', '#b45309', 'rgba(217, 119, 6, 0.12)', 'rgba(217, 119, 6, 0.35)', 'rgba(217, 119, 6, 0.25)', 'rgba(217, 119, 6, 0.2)']
        }
    };
    const palette = (palettes[accent] || palettes.crimson)[mode];
    const variables = ['--brand-primary', '--brand-hover', '--brand-muted-bg', '--brand-border', '--brand-shadow', '--brand-ring'];

    root.classList.toggle('light', mode === 'light');
    root.classList.toggle('dark', mode !== 'light');
    variables.forEach((variable, index) => root.style.setProperty(variable, palette[index]));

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
