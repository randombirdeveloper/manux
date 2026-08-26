<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? __('admin.login.not_found_title')) ?></title>
    
    <!-- Google Font: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 500: '#f43f5e', 600: '#eb1536', 700: '#be123c' },
                        dark: { bg: '#040507', surface: '#0a0b0e', border: '#181a22', muted: '#94a3b8' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white">

    <!-- Ambient Background Glows -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-brand-600/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Main 404 Glassmorphic Container -->
    <div class="w-full max-w-lg bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-8 text-center backdrop-blur-xl relative z-10 space-y-6">
        
        <!-- MANUX Admin Brand Header -->
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <div class="text-left">
                <span class="text-lg font-black tracking-wider uppercase block leading-tight text-white">MANUX</span>
                <span class="text-[9px] text-brand-400 font-bold tracking-widest uppercase block"><?= __('admin.common.admin_panel') ?></span>
            </div>
        </div>

        <!-- SVG 404 Warning Alert Icon -->
        <div class="relative w-24 h-24 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 bg-brand-600/15 rounded-full animate-ping opacity-75"></div>
            <div class="w-24 h-24 rounded-full bg-brand-600/10 border border-brand-600/30 flex items-center justify-center shadow-inner relative z-10">
                <svg class="w-12 h-12 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
        </div>

        <!-- Giant 404 Text & Localized Description -->
        <div class="space-y-2">
            <span class="text-5xl font-black tracking-widest text-transparent bg-clip-text bg-gradient-to-r from-brand-500 via-rose-500 to-amber-500 block">404</span>
            <h1 class="text-xl font-bold text-white tracking-tight">
                <?= htmlspecialchars(__('admin.login.not_found_title')) ?>
            </h1>
            <p class="text-xs text-dark-muted leading-relaxed px-4">
                <?= htmlspecialchars(__('admin.login.not_found_desc')) ?>
            </p>
        </div>

        <!-- Quick Admin Shortcuts -->
        <div class="pt-2 border-t border-dark-border/80 space-y-3">
            <span class="text-[11px] font-semibold text-dark-muted uppercase tracking-wider block">
                <?= htmlspecialchars(__('admin.login.quick_links')) ?>
            </span>
            <div class="grid grid-cols-3 gap-2">
                <a href="<?= htmlspecialchars(route('admin.topics')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-comments text-[10px] text-brand-400"></i>
                    <span><?= htmlspecialchars(__('admin.nav.topics')) ?></span>
                </a>
                <a href="<?= htmlspecialchars(route('admin.categories')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-folder-tree text-[10px] text-brand-400"></i>
                    <span><?= htmlspecialchars(__('admin.nav.categories')) ?></span>
                </a>
                <a href="<?= htmlspecialchars(route('admin.settings')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-gear text-[10px] text-brand-400"></i>
                    <span><?= htmlspecialchars(__('admin.nav.settings')) ?></span>
                </a>
            </div>
        </div>

        <!-- Primary Action Button: "Return to Admin Dashboard" -->
        <div class="pt-2">
            <a href="<?= htmlspecialchars(route('admin.dashboard')) ?>" class="group w-full py-3.5 px-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs transition-all shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2.5 no-underline cursor-pointer">
                <span><?= htmlspecialchars(__('admin.login.back_to_dashboard')) ?></span>
                <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
    </div>
</body>
</html>
