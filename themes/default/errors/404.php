<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? __('messages.not_found_404')) ?></title>
    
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
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Main Public 404 Glassmorphic Container -->
    <div class="w-full max-w-md bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-8 text-center backdrop-blur-xl relative z-10 space-y-6">
        
        <!-- Forum Logo Header -->
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <div class="text-left">
                <span class="text-lg font-black tracking-wider uppercase block leading-tight text-white">MANUX</span>
                <span class="text-[9px] text-brand-400 font-bold tracking-widest uppercase block"><?= __('messages.forum_platform') ?></span>
            </div>
        </div>

        <!-- SVG 404 Question Mark / Search Badge -->
        <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 bg-brand-600/15 rounded-full animate-ping opacity-75"></div>
            <div class="w-20 h-20 rounded-full bg-brand-600/10 border border-brand-600/30 flex items-center justify-center shadow-inner relative z-10">
                <svg class="w-10 h-10 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>
        </div>

        <!-- Giant 404 Text & Localized Description -->
        <div class="space-y-2">
            <span class="text-5xl font-black tracking-widest text-transparent bg-clip-text bg-gradient-to-r from-brand-500 via-rose-500 to-amber-500 block">404</span>
            <h1 class="text-xl font-bold text-white tracking-tight">
                <?= htmlspecialchars(__('messages.not_found_404')) ?>
            </h1>
            <p class="text-xs text-dark-muted leading-relaxed px-2">
                <?= htmlspecialchars(__('messages.not_found')) ?>
            </p>
        </div>

        <!-- Action Button: "Return Home" -->
        <div class="pt-2">
            <a href="<?= htmlspecialchars(url('/')) ?>" class="group w-full py-3.5 px-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs transition-all shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2.5 no-underline cursor-pointer">
                <span><?= htmlspecialchars(__('messages.forum_discussions')) ?></span>
                <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
    </div>
</body>
</html>
