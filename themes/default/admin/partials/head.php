<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= htmlspecialchars($siteDesc ?? '') ?>">
<meta name="keywords" content="<?= htmlspecialchars($siteKeywords ?? '') ?>">
<meta name="author" content="<?= htmlspecialchars($siteAuthor ?? '') ?>">
<meta name="csrf-token" content="<?= \App\Http\Middlewares\CsrfMiddleware::getToken() ?>">
<title><?= htmlspecialchars(($pageTitle ?? __('admin.title')) . ' | ' . ($siteName ?? __('admin.common.default_site_name'))) ?></title>

<!-- Inline Early Theme Resolver (Prevents Flash of Unstyled Content / Dark Flash on Reload) -->
<script>
(function() {
    try {
        var mode = localStorage.getItem('theme_mode') || 'dark';
        var accent = localStorage.getItem('theme_accent') || (mode === 'light' ? 'indigo' : 'crimson');
        var root = document.documentElement;

        if (mode === 'light') {
            root.classList.remove('dark');
            root.classList.add('light');
        } else {
            root.classList.remove('light');
            root.classList.add('dark');
        }

        var accentColors = {
            crimson: {
                dark: { primary: '#eb1536', hover: '#d0102d', mutedBg: 'rgba(235, 21, 54, 0.15)', border: 'rgba(235, 21, 54, 0.4)', shadow: 'rgba(235, 21, 54, 0.3)', ring: 'rgba(235, 21, 54, 0.2)' },
                light: { primary: '#dc2626', hover: '#b91c1c', mutedBg: 'rgba(220, 38, 38, 0.12)', border: 'rgba(220, 38, 38, 0.35)', shadow: 'rgba(220, 38, 38, 0.25)', ring: 'rgba(220, 38, 38, 0.2)' }
            },
            emerald: {
                dark: { primary: '#10b981', hover: '#059669', mutedBg: 'rgba(16, 185, 129, 0.15)', border: 'rgba(16, 185, 129, 0.4)', shadow: 'rgba(16, 185, 129, 0.3)', ring: 'rgba(16, 185, 129, 0.2)' },
                light: { primary: '#059669', hover: '#047857', mutedBg: 'rgba(5, 150, 105, 0.12)', border: 'rgba(5, 150, 105, 0.35)', shadow: 'rgba(5, 150, 105, 0.25)', ring: 'rgba(5, 150, 105, 0.2)' }
            },
            indigo: {
                dark: { primary: '#6366f1', hover: '#4f46e5', mutedBg: 'rgba(99, 102, 241, 0.15)', border: 'rgba(99, 102, 241, 0.4)', shadow: 'rgba(99, 102, 241, 0.3)', ring: 'rgba(99, 102, 241, 0.2)' },
                light: { primary: '#2563eb', hover: '#1d4ed8', mutedBg: 'rgba(37, 99, 235, 0.1)', border: 'rgba(37, 99, 235, 0.25)', shadow: 'rgba(37, 99, 235, 0.25)', ring: 'rgba(37, 99, 235, 0.2)' }
            },
            amber: {
                dark: { primary: '#f59e0b', hover: '#d97706', mutedBg: 'rgba(245, 158, 11, 0.15)', border: 'rgba(245, 158, 11, 0.4)', shadow: 'rgba(245, 158, 11, 0.3)', ring: 'rgba(245, 158, 11, 0.2)' },
                light: { primary: '#d97706', hover: '#b45309', mutedBg: 'rgba(217, 119, 6, 0.12)', border: 'rgba(217, 119, 6, 0.35)', shadow: 'rgba(217, 119, 6, 0.25)', ring: 'rgba(217, 119, 6, 0.2)' }
            }
        };

        var pal = (accentColors[accent] || accentColors.crimson)[mode] || accentColors.crimson.dark;
        root.style.setProperty('--brand-primary', pal.primary);
        root.style.setProperty('--brand-hover', pal.hover);
        root.style.setProperty('--brand-muted-bg', pal.mutedBg);
        root.style.setProperty('--brand-border', pal.border);
        root.style.setProperty('--brand-shadow', pal.shadow);
        root.style.setProperty('--brand-ring', pal.ring);

        window.applyNavMode = function(targetMode) {
            var mybbNav = document.getElementById('mybb-nav-wrapper');
            var sidebarNav = document.getElementById('sidebar-nav-wrapper');
            var sidebarHeader = document.getElementById('sidebar-header-wrapper');
            if (targetMode === 'header') {
                if (mybbNav) mybbNav.classList.remove('hidden');
                if (sidebarNav) sidebarNav.classList.add('hidden');
                if (sidebarHeader) sidebarHeader.classList.add('hidden');
            } else {
                if (mybbNav) mybbNav.classList.add('hidden');
                if (sidebarNav) sidebarNav.classList.remove('hidden');
                if (sidebarHeader) sidebarHeader.classList.remove('hidden');
            }
        };

        var navMode = localStorage.getItem('admin_nav_mode') || 'sidebar';
        document.addEventListener('DOMContentLoaded', function() {
            window.applyNavMode(navMode);
        });
    } catch(e) {}
})();
</script>

<!-- Google Font: Outfit -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- FontAwesome 6 Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

<!-- SweetAlert2 CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- External Admin Custom CSS -->
<link rel="stylesheet" href="<?= url('/assets/css/admin.css') ?>">

<!-- Tailwind CSS Play CDN -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: {
      extend: {
        fontFamily: {
          outfit: ['Outfit', 'sans-serif'],
        },
        colors: {
          brand: {
            DEFAULT: '#eb1536',
            hover: '#be123c',
            50: '#fff1f2',
            100: '#ffe4e6',
            500: '#f43f5e',
            600: '#eb1536',
            700: '#be123c',
            800: '#9f1239',
            900: '#881337',
          },
          dark: {
            bg: '#040507',
            surface: '#0a0b0e',
            elevated: '#0f1116',
            border: '#181a22',
            hover: '#13151c',
            text: '#f8fafc',
            muted: '#94a3b8',
          }
        }
      }
    }
  }
</script>
